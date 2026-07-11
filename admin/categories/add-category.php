<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

function createSlug($text)
{
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = trim($_POST['name']);
    $slug = createSlug($name);
    $status = isset($_POST['status']) ? 1 : 0;

    $check = $conn->prepare("SELECT id FROM categories WHERE name=?");
    $check->bind_param("s", $name);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {

        $message = "<div class='alert alert-danger'>Category already exists.</div>";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO categories (name, slug, status)
            VALUES (?, ?, ?)
        ");

        $stmt->bind_param(
            "ssi",
            $name,
            $slug,
            $status
        );

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>
                            Category added successfully.
                        </div>";
        } else {
            $message = "<div class='alert alert-danger'>
                            ".$stmt->error."
                        </div>";
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

    <h2 class="mb-4">Add Category</h2>

    <?php echo $message; ?>

    <div class="card shadow">

        <div class="card-body">

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">
                        Category Name
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        placeholder="Example: SSC"
                        required>

                </div>

                <div class="form-check mb-3">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="status"
                        checked>

                    <label class="form-check-label">

                        Active Category

                    </label>

                </div>

                <button
                    type="submit"
                    class="btn btn-success">

                    Add Category

                </button>

                <a
                    href="manage-categories.php"
                    class="btn btn-secondary">

                    Back

                </a>

            </form>

        </div>

    </div>

</div>

<?php include '../includes/footer.php'; ?>