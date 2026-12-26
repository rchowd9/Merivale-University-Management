<?php
// Run a query and return the first row, or false.
function one(PDO $pdo, string $sql, array $params = []): array|false
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetch(PDO::FETCH_ASSOC);
}
