<?php
require_once 'config.php';
$pdo = getDBConnection();
$message = '';
$authors = getAuthors($pdo);

function getNextBookId($pdo) {
    $stmt = $pdo->query("
        SELECT MIN(t1.id + 1) AS next_id
        FROM books t1
        LEFT JOIN books t2 ON t1.id + 1 = t2.id
        WHERE t2.id IS NULL
    ");
    $nextId = $stmt->fetchColumn();
    if (!$nextId) $nextId = 1;
    return $nextId;
}

if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title'] ?? '');
    $year = intval($_POST['year'] ?? 0);
    $status = $_POST['status'] ?? 'თავისუფალი';
    $authorsManual = trim($_POST['authors_manual'] ?? '');
    
    if (!empty($title) && $year >= 1000 && $year <= date('Y') && !empty($authorsManual)) {
        $nextId = getNextBookId($pdo);
        $stmt = $pdo->prepare("INSERT INTO books (id, title, publication_year, status) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$nextId, $title, $year, $status])) {
            $bookId = $nextId;
            $authorNames = array_map('trim', explode(',', $authorsManual));
            $stmtAuthor = $pdo->prepare("SELECT id FROM authors WHERE name = ?");
            $stmtInsertAuthor = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
            $stmtLink = $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)");
            foreach ($authorNames as $authorName) {
                if ($authorName === '') continue;
                $stmtAuthor->execute([$authorName]);
                $authorId = $stmtAuthor->fetchColumn();
                if (!$authorId) {
                    $stmtInsertAuthor->execute([$authorName]);
                    $authorId = $pdo->lastInsertId();
                }
                $stmtLink->execute([$bookId, $authorId]);
            }
            header('Location: index.php?message=' . urlencode('წიგნი წარმატებით დაემატა!') . '&type=success');
            exit;
        } else {
            header('Location: index.php?message=' . urlencode('შეცდომა წიგნის დამატებისას!') . '&type=error');
            exit;
        }
    } else {
        header('Location: index.php?message=' . urlencode('შეავსეთ ყველა სავალდებულო ველი სწორად!') . '&type=error');
        exit;
    }
}

$editingBook = null;

if (isset($_GET['edit'])) {
    $bookId = intval($_GET['edit']);
    $editingBook = getBookById($pdo, $bookId);
    if (!$editingBook) {
        header('Location: index.php?message=' . urlencode('წიგნი ვერ მოიძებნა!') . '&type=error');
        exit;
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $bookId = intval($_POST['book_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $year = intval($_POST['year'] ?? 0);
    $status = $_POST['status'] ?? 'თავისუფალი';
    $authorsManual = trim($_POST['authors_manual'] ?? '');

    if (!empty($title) && $year >= 1000 && $year <= date('Y') && !empty($authorsManual)) {
        $currentBook = getBookById($pdo, $bookId);
        $stmtA = $pdo->prepare("
            SELECT GROUP_CONCAT(a.name SEPARATOR ', ') 
            FROM authors a 
            JOIN book_authors ba ON a.id = ba.author_id 
            WHERE ba.book_id = ?");
        $stmtA->execute([$bookId]);
        $currentAuthors = $stmtA->fetchColumn();

        if ($currentBook['title'] === $title && $currentBook['publication_year'] == $year &&
            $currentBook['status'] === $status && $currentAuthors === $authorsManual) {
            $message = '<div class="alert error">ცვლილებები არ განხორციელებულა, მონაცემები იგივეა</div>';
        } else {
            if (updateBookWithManualAuthors($pdo, $bookId, $title, $year, $status, $authorsManual)) {
                header('Location: index.php?message=' . urlencode('მონაცემები წარმატებით განახლდა!') . '&type=success');
                exit;
            } else {
                header('Location: index.php?message=' . urlencode('შეცდომა მონაცემების განახლებისას!') . '&type=error');
                exit;
            }
        }
    } else {
        $message = '<div class="alert error">შეავსეთ ყველა სავალდებულო ველი სწორად!</div>';
    }
}

if (isset($_GET['delete'])) {
    $bookId = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
    if ($stmt->execute([$bookId])) {
        header('Location: index.php');
        exit;
    } else {
        header('Location: index.php?message=' . urlencode('წიგნის წაშლა ვერ მოხერხდა!') . '&type=error');
        exit;
    }
}

function updateBookWithManualAuthors($pdo, $bookId, $title, $year, $status, $authorsManual) {
    $stmt = $pdo->prepare("UPDATE books SET title=?, publication_year=?, status=? WHERE id=?");
    if (!$stmt->execute([$title, $year, $status, $bookId])) return false;
    $stmtDel = $pdo->prepare("DELETE FROM book_authors WHERE book_id=?");
    $stmtDel->execute([$bookId]);
    $authorNames = array_map('trim', explode(',', $authorsManual));
    $stmtAuthor = $pdo->prepare("SELECT id FROM authors WHERE name = ?");
    $stmtInsertAuthor = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
    $stmtLink = $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)");
    foreach ($authorNames as $authorName) {
        if ($authorName === '') continue;
        $stmtAuthor->execute([$authorName]);
        $authorId = $stmtAuthor->fetchColumn();
        if (!$authorId) {
            $stmtInsertAuthor->execute([$authorName]);
            $authorId = $pdo->lastInsertId();
        }
        $stmtLink->execute([$bookId, $authorId]);
    }
    return true;
}
?>

<!DOCTYPE html>
<html lang="ka">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>წიგნები</title>
<link rel="stylesheet" href="style.css">
<style>#addBookForm { display:none; margin-bottom:20px; }</style>
</head>
<body>
<div class="container">
<h1>წიგნები</h1>
<?php echo $message; ?>
<button id="toggleAddBtn" class="btn btn-primary">ახალი წიგნის დამატება</button>
<form method="POST" id="addBookForm">
<input type="hidden" name="action" value="add">
<div class="form-group">
<label>დასახელება *</label>
<input type="text" name="title" required>
</div>
<div class="form-group">
<label>გამოშვების წელი *</label>
<input type="number" name="year" min="1000" max="<?php echo date('Y'); ?>" required>
</div>
<div class="form-group">
<label>ავტორები *</label>
<input type="text" name="authors_manual" placeholder="მაგ: გიორგი ჭავჭავაძე, ნინო ჯაფარიძე" required>
</div>
<div class="form-group">
<label>სტატუსი *</label>
<label><input type="radio" name="status" value="თავისუფალი" checked> თავისუფალი</label>
<label><input type="radio" name="status" value="დაკავებული"> დაკავებული</label>
</div>
<button type="submit" class="btn btn-primary">დამატება</button>
</form>

<input type="text" id="search" placeholder="ძებნა წიგნის ან ავტორის მიხედვით" style="width:100%; padding:10px; margin:20px 0;">

<div class="table-wrapper">
<table id="books-table">
<thead>
<tr>
<th>ID</th>
<th>დასახელება</th>
<th>ავტორები</th>
<th>გამოშვების წელი</th>
<th>სტატუსი</th>
<th>რედაქტირება</th>
<th>წაშლა</th>
</tr>
</thead>
<tbody>
<?php
$stmt = $pdo->query("
SELECT b.id, b.title, b.publication_year, b.status,
GROUP_CONCAT(a.name SEPARATOR ', ') AS authors
FROM books b
LEFT JOIN book_authors ba ON b.id = ba.book_id
LEFT JOIN authors a ON ba.author_id = a.id
GROUP BY b.id
ORDER BY b.id
");
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($books as $book):
?>
<tr>
<td><?php echo $book['id']; ?></td>
<td><?php echo htmlspecialchars($book['title']); ?></td>
<td><?php echo htmlspecialchars($book['authors']); ?></td>
<td><?php echo $book['publication_year']; ?></td>
<td><?php echo $book['status']; ?></td>
<td><a href="?edit=<?php echo $book['id']; ?>">რედაქტირება</a></td>
<td><a href="?delete=<?php echo $book['id']; ?>" onclick="return confirm('ნამდვილად გსურთ წაშლა?')">წაშლა</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?php if($editingBook): ?>
<h2>წიგნის რედაქტირება</h2>
<form method="POST">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="book_id" value="<?php echo $editingBook['id']; ?>">
<div class="form-group">
<label>დასახელება *</label>
<input type="text" name="title" value="<?php echo htmlspecialchars($editingBook['title']); ?>" required>
</div>
<div class="form-group">
<label>გამოშვების წელი *</label>
<input type="number" name="year" min="1000" max="<?php echo date('Y'); ?>" value="<?php echo $editingBook['publication_year']; ?>" required>
</div>
<div class="form-group">
<label>ავტორები *</label>
<input type="text" name="authors_manual" value="<?php
$stmtA = $pdo->prepare("
SELECT GROUP_CONCAT(a.name SEPARATOR ', ') 
FROM authors a 
JOIN book_authors ba ON a.id = ba.author_id 
WHERE ba.book_id = ?");
$stmtA->execute([$editingBook['id']]);
echo $stmtA->fetchColumn();
?>" required>
</div>
<div class="form-group">
<label>სტატუსი *</label>
<label><input type="radio" name="status" value="თავისუფალი" <?php echo $editingBook['status']=='თავისუფალი'?'checked':''; ?>> თავისუფალი</label>
<label><input type="radio" name="status" value="დაკავებული" <?php echo $editingBook['status']=='დაკავებული'?'checked':''; ?>> დაკავებული</label>
</div>
<button type="submit" class="btn btn-primary">განახლება</button>
</form>
<?php endif; ?>

<script>
const toggleBtn = document.getElementById('toggleAddBtn');
const addForm = document.getElementById('addBookForm');
toggleBtn.addEventListener('click', ()=>{addForm.style.display=addForm.style.display==='none'?'block':'none';});

const searchInput = document.getElementById('search');
searchInput.addEventListener('keyup', function(){
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#books-table tbody tr');
    rows.forEach(row=>{
        const title = row.children[1].textContent.toLowerCase();
        const authors = row.children[2].textContent.toLowerCase();
        row.style.display=(title.includes(filter)||authors.includes(filter))?'':'none';
    });
});
</script>
</div>
</body>
</html>
