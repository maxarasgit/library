<?php
// Database connection
function getDBConnection() {
    $host = 'localhost';
    $db   = 'library_db';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    try {
         return new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $e) {
         die('DB Connection Failed: ' . $e->getMessage());
    }
}

// Get all authors
function getAuthors($pdo) {
    return $pdo->query("SELECT * FROM authors ORDER BY name")->fetchAll();
}

// Get a book by ID
function getBookById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $book = $stmt->fetch();

    if ($book) {
        // Get related author IDs
        $authorStmt = $pdo->prepare("SELECT author_id FROM book_authors WHERE book_id = ?");
        $authorStmt->execute([$id]);
        $book['author_ids'] = implode(',', $authorStmt->fetchAll(PDO::FETCH_COLUMN));
    }
    return $book;
}

// Update a book
function updateBook($pdo, $id, $title, $year, $status, $authorIds) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE books SET title=?, publication_year=?, status=? WHERE id=?");
        $stmt->execute([$title, $year, $status, $id]);

        // Delete old author links
        $pdo->prepare("DELETE FROM book_authors WHERE book_id=?")->execute([$id]);

        // Insert new author links
        $stmtLink = $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)");
        foreach ($authorIds as $authorId) {
            $stmtLink->execute([$id, $authorId]);
        }

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}
?>
