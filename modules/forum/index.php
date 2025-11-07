<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// All authenticated users can access the forum
?>
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-comments"></i> Forum</h5>
                <div>
                    <a href="new_thread.php" class="btn btn-primary btn-sm me-2"><i class="fas fa-plus"></i> New Thread</a>
                    <a href="search.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-search"></i> Search</a>
                </div>
            </div>
            <div class="card-body">
                <?php
                // Fetch categories
                $categories_stmt = $conn->prepare("SELECT fc.*, COUNT(ft.id) as thread_count FROM forum_categories fc LEFT JOIN forum_threads ft ON fc.id = ft.category_id GROUP BY fc.id ORDER BY fc.name");
                $categories_stmt->execute();
                $categories_result = $categories_stmt->get_result();
                
                if ($categories_result->num_rows > 0) {
                    echo "<div class='row'>";
                    while ($category = $categories_result->fetch_assoc()) {
                        echo "<div class='col-md-6 col-lg-4 mb-3'>";
                        echo "<div class='card'>";
                        echo "<div class='card-body'>";
                        echo "<h5 class='card-title'>" . htmlspecialchars($category['name']) . "</h5>";
                        echo "<p class='card-text'>" . htmlspecialchars($category['description']) . "</p>";
                        echo "<p class='text-muted small'>Threads: " . $category['thread_count'] . "</p>";
                        echo "<a href='category.php?id=" . $category['id'] . "' class='btn btn-outline-primary btn-sm'>View Threads</a>";
                        echo "</div>";
                        echo "</div>";
                        echo "</div>";
                    }
                    echo "</div>";
                } else {
                    echo "<p class='text-center text-muted'>No categories available.</p>";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>