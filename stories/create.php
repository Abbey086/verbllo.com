<?php
require_once '../config/config.php';
require_once '../classes/User.php';
require_once '../classes/Story.php';

$user = new User();
$story = new Story();

// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$currentUser = $user->getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $tags = array_filter(array_map('trim', explode(',', $_POST['tags'] ?? '')));

    if (empty($title) || empty($description) || empty($genre)) {
        $error = 'Please fill in all required fields';
    } elseif (strlen($title) > 200) {
        $error = 'Title must be less than 200 characters';
    } else {
        $result = $story->createStory($currentUser['id'], $title, $description, $genre, $tags);
        if ($result['success']) {
            header('Location: manage.php?created=' . $result['story_id']);
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

$genres = ['Fantasy', 'Romance', 'Mystery', 'Sci-Fi', 'Horror', 'Adventure', 'Drama', 'Comedy', 'Thriller', 'Historical'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Story - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#64748b',
                        accent: '#f59e0b',
                        background: '#ffffff',
                        foreground: '#1f2937'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="../index.php" class="text-2xl font-bold text-primary">Wrimo</a>
                </div>
                <div class="flex items-center gap-4">
                    <a href="../dashboard.php" class="text-secondary hover:text-primary transition-colors">Dashboard</a>
                    <a href="manage.php" class="text-secondary hover:text-primary transition-colors">My Stories</a>
                    <span class="text-secondary"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-foreground">Create New Story</h1>
            <p class="text-secondary mt-2">Start your creative journey by setting up your story details.</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-lg shadow-md p-6 border">
            <form method="POST" class="space-y-6">
                <div>
                    <label for="title" class="block text-sm font-medium text-foreground mb-2">
                        Story Title *
                    </label>
                    <input 
                        type="text" 
                        id="title" 
                        name="title" 
                        required
                        maxlength="200"
                        value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="Enter your story title"
                    >
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-foreground mb-2">
                        Description *
                    </label>
                    <textarea 
                        id="description" 
                        name="description" 
                        required
                        rows="4"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="Describe your story to attract readers..."
                    ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="genre" class="block text-sm font-medium text-foreground mb-2">
                            Genre *
                        </label>
                        <select 
                            id="genre" 
                            name="genre" 
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        >
                            <option value="">Select a genre</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?php echo $g; ?>" <?php echo ($_POST['genre'] ?? '') === $g ? 'selected' : ''; ?>>
                                    <?php echo $g; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="tags" class="block text-sm font-medium text-foreground mb-2">
                            Tags (optional)
                        </label>
                        <input 
                            type="text" 
                            id="tags" 
                            name="tags" 
                            value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                            placeholder="romance, adventure, magic (comma separated)"
                        >
                        <p class="text-sm text-secondary mt-1">Separate tags with commas</p>
                    </div>
                </div>

                <div class="flex justify-between items-center pt-6">
                    <a href="manage.php" class="text-secondary hover:text-primary transition-colors">
                        ← Back to My Stories
                    </a>
                    <button 
                        type="submit"
                        class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors"
                    >
                        Create Story
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
