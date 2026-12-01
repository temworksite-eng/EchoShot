<?php
declare(strict_types=1);

/** Used only by guarded CLI migration and tests. Does not drop or rebuild data. */
function apply_echoshot_schema(PDO $pdo, string $projectRoot): array
{
    $database=(string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($database==='') throw new RuntimeException('Select a database before migration.');
    $lockName='echoshot_schema_'.substr(hash('sha256',$database),0,40);
    $lock=$pdo->prepare('SELECT GET_LOCK(?, 10)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn()!==1) throw new RuntimeException('Another schema change is in progress.');
    try {
        $sql=file_get_contents($projectRoot.'/setup/hosting-schema.sql');
        if ($sql===false) throw new RuntimeException('The schema file is missing.');
        // This controlled schema contains no stored programs or semicolons inside SQL literals.
        foreach (preg_split('/;\s*(?:\r?\n|$)/',$sql) as $statement) {
            if (trim($statement)!=='') $pdo->exec($statement);
        }
        $columns=$pdo->query('SHOW COLUMNS FROM accounts')->fetchAll(PDO::FETCH_ASSOC);
        $map=[]; foreach ($columns as $column) $map[$column['Field']]=$column;
        if (!isset($map['provider']) || !preg_match('/^enum\(.*\)$/is',$map['provider']['Type'])) {
            throw new RuntimeException('The account provider column needs a manual compatibility review.');
        }
        if (!str_contains($map['provider']['Type'],"'local'")) {
            // Preserve any existing enum values; append the local identity type.
            $type=substr($map['provider']['Type'],0,-1).", 'local')";
            $pdo->exec('ALTER TABLE accounts MODIFY COLUMN provider '.$type.' NOT NULL');
        }
        if (!isset($map['password_hash'])) $pdo->exec('ALTER TABLE accounts ADD COLUMN password_hash VARCHAR(255) NULL AFTER email');
        if (!isset($map['login_email_key'])) {
            $pdo->exec("ALTER TABLE accounts ADD COLUMN login_email_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
                        ADD UNIQUE KEY account_login_email (login_email_key)");
        }
        $pdo->exec("UPDATE accounts SET login_email_key = provider_subject
                    WHERE provider = 'local' AND password_hash IS NOT NULL AND login_email_key IS NULL");
        if (!$pdo->query("SHOW COLUMNS FROM notification_dismissals LIKE 'undo_token'")->fetchColumn()) {
            $pdo->exec(
                'ALTER TABLE notification_dismissals
                 ADD COLUMN undo_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
                 ADD KEY notification_undo (account_id, undo_token)'
            );
        }
        $record=$pdo->prepare('INSERT IGNORE INTO schema_migrations (version) VALUES (?)');
        $record->execute(['20261128_codex_requirements']);
        $record->execute(['20261129_web_push']);
        $record->execute(['20261129_notification_reads']);
        $record->execute(['20261129_notification_dismissals']);
        $record->execute(['20261129_notification_undo']);
        $record->execute(['20261130_oauth_password']);
        return ['Missing application tables created without replacing records.',
            'Local-account provider and password sign-in keys confirmed.',
            'Requirements, Web Push and notification history migrations recorded.'];
    } finally {
        $release=$pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
}
