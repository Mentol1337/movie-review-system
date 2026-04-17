<?php
require 'config.php';

$message = '';

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'movie') {
        $message = 'Фільм додано.';
    }
    if ($_GET['success'] === 'review') {
        $message = 'Відгук додано.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_movie') {
        $title = trim($_POST['title'] ?? '');
        $year = (int)($_POST['release_year'] ?? 0);
        $country = trim($_POST['country'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $genre_id = (int)($_POST['genre_id'] ?? 0);

        if ($title !== '' && $year > 0 && $genre_id > 0) {
            $stmt = $conn->prepare("INSERT INTO movies (title, release_year, description, country, genre_id, average_rating) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("sissi", $title, $year, $description, $country, $genre_id);
            $stmt->execute();
$stmt->close();
header("Location: index.php?success=movie");
exit;
        }
    }

    if ($action === 'add_review') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $movie_id = (int)($_POST['movie_id'] ?? 0);
        $rating = (int)($_POST['rating_value'] ?? 0);
        $text = trim($_POST['review_text'] ?? '');

        if ($user_id > 0 && $movie_id > 0 && $rating >= 1 && $rating <= 10 && $text !== '') {
            $date = date('Y-m-d');
            $status = 'approved';

            $stmt = $conn->prepare("INSERT INTO reviews (user_id, movie_id, review_text, review_date, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $user_id, $movie_id, $text, $date, $status);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("INSERT INTO ratings (user_id, movie_id, rating_value) VALUES (?, ?, ?)");
$stmt->bind_param("iii", $user_id, $movie_id, $rating);
$stmt->execute();
$stmt->close();

header("Location: index.php?success=review");
exit;
        }
    }
}

$genres = $conn->query("SELECT * FROM genres ORDER BY genre_name");
$users = $conn->query("SELECT user_id, name FROM users WHERE role='user' ORDER BY name");

$movies = $conn->query("
    SELECT 
        m.movie_id,
        m.title,
        m.release_year,
        m.description,
        m.country,
        g.genre_name,
        COALESCE(AVG(r.rating_value), 0) AS average_rating
    FROM movies m
    JOIN genres g ON m.genre_id = g.genre_id
    LEFT JOIN ratings r ON m.movie_id = r.movie_id
    GROUP BY m.movie_id, m.title, m.release_year, m.description, m.country, g.genre_name
    ORDER BY m.movie_id DESC
");

$reviews = $conn->query("
    SELECT r.review_text, r.review_date, u.name AS user_name, m.title AS movie_title
    FROM reviews r
    JOIN users u ON r.user_id = u.user_id
    JOIN movies m ON r.movie_id = m.movie_id
    ORDER BY r.review_id DESC
");
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MovieReview System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="container topbar">
        <div>
            <h1>MovieReview System</h1>
            <p>Автоматизована система управління відгуками про фільми</p>
        </div>
        <nav>
            <a href="#movies">Фільми</a>
            <a href="#reviews">Відгуки</a>
            <a href="#forms">Форми</a>
        </nav>
    </div>
</header>

<main class="container">
    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <section class="hero">
        <div>
            <span class="tag">Інформаційна система</span>
            <h2>Керуйте фільмами, оцінками та відгуками в одному місці</h2>
            <p>Сайт підключений до MySQL і відображає фільми, відгуки та оцінки з бази даних.</p>
        </div>
        <div class="panel dark">
            <h3>Основні можливості</h3>
            <ul>
                <li>Перегляд фільмів</li>
                <li>Додавання нових фільмів</li>
                <li>Додавання відгуків</li>
                <li>Автоматичний рейтинг</li>
            </ul>
        </div>
    </section>

    <section id="movies">
        <h2>Список фільмів</h2>
        <div class="grid movies">
            <?php while ($movie = $movies->fetch_assoc()): ?>
                <div class="card">
                    <div class="movie-top">
                        <div>
                            <h3><?= htmlspecialchars($movie['title']) ?></h3>
                            <p class="muted">
                                <?= htmlspecialchars($movie['genre_name']) ?> •
                                <?= (int)$movie['release_year'] ?> •
                                <?= htmlspecialchars($movie['country']) ?>
                            </p>
                        </div>
                        <div class="rating">⭐ <?= number_format((float)$movie['average_rating'], 1) ?></div>
                    </div>
                    <p><?= htmlspecialchars($movie['description']) ?></p>
                </div>
            <?php endwhile; ?>
        </div>
    </section>

    <section id="reviews">
        <h2>Останні відгуки</h2>
        <div class="grid reviews">
            <?php while ($review = $reviews->fetch_assoc()): ?>
                <div class="card">
                    <div class="review-top">
                        <strong><?= htmlspecialchars($review['user_name']) ?></strong>
                        <span class="muted"><?= date('d.m.Y', strtotime($review['review_date'])) ?></span>
                    </div>
                    <div class="muted">Фільм: <?= htmlspecialchars($review['movie_title']) ?></div>
                    <p><?= htmlspecialchars($review['review_text']) ?></p>
                </div>
            <?php endwhile; ?>
        </div>
    </section>

    <section id="forms" class="grid forms">
        <div class="card">
            <h2>Додати фільм</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_movie">
                <input type="text" name="title" placeholder="Назва фільму" required>
                <input type="number" name="release_year" placeholder="Рік випуску" required>
                <input type="text" name="country" placeholder="Країна">
                <select name="genre_id" required>
                    <option value="">Оберіть жанр</option>
                    <?php
                    $genres->data_seek(0);
                    while ($genre = $genres->fetch_assoc()):
                    ?>
                        <option value="<?= $genre['genre_id'] ?>"><?= htmlspecialchars($genre['genre_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <textarea name="description" placeholder="Опис фільму"></textarea>
                <button type="submit">Додати фільм</button>
            </form>
        </div>

        <div class="card dark">
            <h2>Додати відгук</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_review">
                <select name="user_id" required>
                    <option value="">Оберіть користувача</option>
                    <?php while ($userRow = $users->fetch_assoc()): ?>
                        <option value="<?= $userRow['user_id'] ?>"><?= htmlspecialchars($userRow['name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="movie_id" required>
                    <option value="">Оберіть фільм</option>
                    <?php
                    $movies2 = $conn->query("SELECT movie_id, title FROM movies ORDER BY title");
                    while ($m = $movies2->fetch_assoc()):
                    ?>
                        <option value="<?= $m['movie_id'] ?>"><?= htmlspecialchars($m['title']) ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="rating_value" required>
                    <option value="">Оцінка</option>
                    <?php for ($i = 1; $i <= 10; $i++): ?>
                        <option value="<?= $i ?>"><?= $i ?></option>
                    <?php endfor; ?>
                </select>
                <textarea name="review_text" placeholder="Текст відгуку" required></textarea>
                <button type="submit">Додати відгук</button>
            </form>
        </div>
    </section>
</main>

</body>
</html>
<?php $conn->close(); ?>