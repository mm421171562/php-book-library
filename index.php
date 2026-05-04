<?php
session_start();

$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ["id" => 1, "title" => "The Great Gatsby", "author" => "F. Scott Fitzgerald", "genre" => "Fiction", "year" => 1925, "pages" => 180],
        ["id" => 2, "title" => "A Brief History of Time", "author" => "Stephen Hawking", "genre" => "Science", "year" => 1988, "pages" => 256],
        ["id" => 3, "title" => "Steve Jobs", "author" => "Walter Isaacson", "genre" => "Biography", "year" => 2011, "pages" => 656]
    ];
}

$errors = [];
$submittedData = [
    "id" => "", "title" => "", "author" => "", "genre" => "", "year" => "", "pages" => ""
];
$isEditMode = false;

if (isset($_GET['edit_id'])) {
    $isEditMode = true;
    $editId = (int)$_GET['edit_id'];
    
    foreach ($_SESSION['books'] as $book) {
        if ($book['id'] === $editId) {
            $submittedData = $book;
            break;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $deleteId = (int)$_POST['delete_id']; 

                $_SESSION['books'] = array_filter($_SESSION['books'], function($book) use ($deleteId) {
            return $book['id'] !== $deleteId;
        });
        
        $_SESSION['books'] = array_values($_SESSION['books']);
        
        $_SESSION['success_message'] = "Book deleted successfully.";
        header("Location: index.php");
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'save') {
        
        $submittedData['id'] = isset($_POST['id']) ? trim($_POST['id']) : "";
        $submittedData['title'] = htmlspecialchars(trim($_POST['title']));
        $submittedData['author'] = htmlspecialchars(trim($_POST['author']));
        $submittedData['genre'] = htmlspecialchars(trim($_POST['genre']));
        $submittedData['year'] = trim($_POST['year']);
        $submittedData['pages'] = trim($_POST['pages']);

        
        $titleLength = strlen($submittedData['title']);
        if (empty($submittedData['title']) || $titleLength < 3 || $titleLength > 120) {
            $errors['title'] = "Title must be between 3 and 120 characters.";
        }

        if (empty($submittedData['author'])) {
            $errors['author'] = "Author is required.";
        } else {
            $authorWords = explode(" ", $submittedData['author']);
            $authorWords = array_filter($authorWords); // Removes empty elements from multi-spaces
            if (count($authorWords) < 2) {
                $errors['author'] = "Author must contain at least 2 words.";
            }
        }

        if (!in_array($submittedData['genre'], $genres)) {
            $errors['genre'] = "Invalid genre selected.";
        }

        $currentYear = date("Y");
        if (!is_numeric($submittedData['year']) || $submittedData['year'] < 1000 || $submittedData['year'] > $currentYear) {
            $errors['year'] = "Year must be a 4-digit number between 1000 and " . $currentYear . ".";
        }

        if (!filter_var($submittedData['pages'], FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)))) {
            $errors['pages'] = "Pages must be a positive integer greater than 0.";
        }

        if (empty($errors)) {
            if (!empty($submittedData['id'])) {
                $updateId = (int)$submittedData['id'];
                foreach ($_SESSION['books'] as $index => $book) {
                    if ($book['id'] === $updateId) {
                        $_SESSION['books'][$index] = [
                            "id" => $updateId,
                            "title" => $submittedData['title'],
                            "author" => $submittedData['author'],
                            "genre" => $submittedData['genre'],
                            "year" => (int)$submittedData['year'],
                            "pages" => (int)$submittedData['pages']
                        ];
                        break;
                    }
                }
                $_SESSION['success_message'] = "Book updated successfully.";
            } else {
                $maxId = 0;
                foreach ($_SESSION['books'] as $book) {
                    if ($book['id'] > $maxId) {
                        $maxId = $book['id'];
                    }
                }
                $newId = $maxId + 1;

                $_SESSION['books'][] = [
                    "id" => $newId,
                    "title" => $submittedData['title'],
                    "author" => $submittedData['author'],
                    "genre" => $submittedData['genre'],
                    "year" => (int)$submittedData['year'],
                    "pages" => (int)$submittedData['pages']
                ];
                $_SESSION['success_message'] = "Book added successfully.";
            }

            header("Location: index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Book Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="container mt-5">
        <h2 class="mb-4">Personal Book Library</h2>

        <?php
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($_SESSION['success_message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        unset($_SESSION['success_message']);
    }
    ?>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0"><?php echo $isEditMode ? "Edit Book" : "Add New Book"; ?></h5>
                    </div>
                    <div class="card-body">

                        <?php
                    if (!empty($errors)) {
                        echo '<div class="alert alert-danger py-2">Please fix the errors below.</div>';
                    }
                    ?>

                        <form action="index.php" method="POST">
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="id"
                                value="<?php echo htmlspecialchars($submittedData['id']); ?>">

                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text"
                                    class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>"
                                    id="title" name="title"
                                    value="<?php echo htmlspecialchars($submittedData['title']); ?>">
                                <?php if (isset($errors['title'])): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($errors['title']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input type="text"
                                    class="form-control <?php echo isset($errors['author']) ? 'is-invalid' : ''; ?>"
                                    id="author" name="author"
                                    value="<?php echo htmlspecialchars($submittedData['author']); ?>">
                                <?php if (isset($errors['author'])): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($errors['author']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="genre" class="form-label">Genre</label>
                                <select class="form-select <?php echo isset($errors['genre']) ? 'is-invalid' : ''; ?>"
                                    id="genre" name="genre">
                                    <option value="">Select Genre...</option>
                                    <?php foreach ($genres as $genre): ?>
                                    <option value="<?php echo htmlspecialchars($genre); ?>"
                                        <?php echo ($submittedData['genre'] === $genre) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($genre); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['genre'])): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($errors['genre']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input type="number"
                                    class="form-control <?php echo isset($errors['year']) ? 'is-invalid' : ''; ?>"
                                    id="year" name="year"
                                    value="<?php echo htmlspecialchars($submittedData['year']); ?>">
                                <?php if (isset($errors['year'])): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($errors['year']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="pages" class="form-label">Pages</label>
                                <input type="number"
                                    class="form-control <?php echo isset($errors['pages']) ? 'is-invalid' : ''; ?>"
                                    id="pages" name="pages"
                                    value="<?php echo htmlspecialchars($submittedData['pages']); ?>">
                                <?php if (isset($errors['pages'])): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($errors['pages']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit"
                                    class="btn btn-primary"><?php echo $isEditMode ? "Update Book" : "Add Book"; ?></button>
                                <?php if ($isEditMode): ?>
                                <a href="index.php" class="btn btn-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Genre</th>
                                        <th>Year</th>
                                        <th>Pages</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($_SESSION['books'])): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No books found.</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($_SESSION['books'] as $book): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($book['id']); ?></td>
                                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                                        <td><?php echo htmlspecialchars($book['genre']); ?></td>
                                        <td><?php echo htmlspecialchars($book['year']); ?></td>
                                        <td><?php echo htmlspecialchars($book['pages']); ?></td>
                                        <td>
                                            <a href="index.php?edit_id=<?php echo $book['id']; ?>"
                                                class="btn btn-sm btn-warning mb-1">Edit</a>

                                            <button type="button" class="btn btn-sm btn-danger mb-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal<?php echo $book['id']; ?>">
                                                Delete
                                            </button>

                                            <div class="modal fade" id="deleteModal<?php echo $book['id']; ?>"
                                                tabindex="-1"
                                                aria-labelledby="deleteModalLabel<?php echo $book['id']; ?>"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"
                                                                id="deleteModalLabel<?php echo $book['id']; ?>">Confirm
                                                                Deletion</h5>
                                                            <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Permanently delete
                                                            "<strong><?php echo htmlspecialchars($book['title']); ?></strong>"?
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary"
                                                                data-bs-dismiss="modal">Cancel</button>
                                                            <form action="index.php" method="POST" class="d-inline">
                                                                <input type="hidden" name="action" value="delete">
                                                                <input type="hidden" name="delete_id"
                                                                    value="<?php echo $book['id']; ?>">
                                                                <button type="submit"
                                                                    class="btn btn-danger">Confirm</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>