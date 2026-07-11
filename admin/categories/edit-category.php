<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Category ID");
}

$id = (int)$_GET['id'];
$message = "";

function createSlug($text)
{
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

$stmt = $conn->prepare("SELECT * FROM categories WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Category not found");
}

$category = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = trim($_POST['name']);
    $slug = createSlug($name);
    $status = isset($_POST['status']) ? 1 : 0;

    $update = $conn->prepare("
        UPDATE categories
        SET name=?, slug=?, status=?
        WHERE id=?
    ");

    $update->bind_param("ssii", $name, $slug, $status, $id);

    if ($update->execute()) {
        $message = "<div class='alert alert-success'>Category updated successfully.</div>";

        $stmt->execute();
        $result = $stmt->get_result();
        $category = $result->fetch_assoc();

    } else {
        $message = "<div class='alert alert-danger'>".$update->error."</div>";
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

    <h2 class="mb-4">Edit Category</h2>

    <?php echo $message; ?>

    <div class="card shadow">

        <div class="card-body">

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Category Name</label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="<?php echo htmlspecialchars($category['name']); ?>"
                        required>
                </div>

                <div class="form-check mb-3">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="status"
                        <?php echo ($category['status'] == 1) ? 'checked' : ''; ?>>

                    <label class="form-check-label">
                        Active Category
                    </label>

                </div>

                <button type="submit" class="btn btn-success">
                    Update Category
                </button>

                <a href="manage-categories.php" class="btn btn-secondary">
                    Back
                </a>

            </form>

        </div>

    </div>

</div>

<?php include '../includes/footer.php'; ?>