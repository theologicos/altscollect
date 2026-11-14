<?php

return function (PDO $db): void {
    $db->exec(
        "INSERT INTO users (name, email, password) VALUES
        ('admin ', 'admin@example.com', '" . password_hash('password', PASSWORD_DEFAULT) . "')"
    );
};
