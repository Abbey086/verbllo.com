<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'classes/User.php';
require_once 'classes/Story.php';

$user = new User();
$story = new Story();
$isLoggedIn = $user->isLoggedIn();
$currentUser = $isLoggedIn ? $user->getCurrentUser() : null;

// Get featured stories (latest published)
$featuredStories = $story->getPublishedStories(6, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Read & Write Stories</title>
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
<body class="bg-background text-foreground min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-primary">Wrimo</h1>
                </div>
                <div class="flex items-center gap-4">
                    <!-- Updated browse link -->
                    <a href="browse.php" class="text-secondary hover:text-primary transition-colors">Browse</a>
                    <a href="#" class="text-secondary hover:text-primary transition-colors">Write</a>
                    <?php if ($isLoggedIn): ?>
                        <div class="relative group">
                            <button class="flex items-center gap-2 text-secondary hover:text-primary transition-colors">
                                <span><?php echo htmlspecialchars($currentUser['username']); ?></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all">
                                <a href="dashboard.php" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">Dashboard</a>
                                <a href="#" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">Profile</a>
                                <hr class="my-1">
                                <a href="auth/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-50">Sign Out</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="auth/login.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Sign In
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center mb-12">
            <h2 class="text-4xl font-bold text-foreground mb-4">
                Discover Amazing Stories
            </h2>
            <p class="text-xl text-secondary max-w-2xl mx-auto">
                Read captivating stories from talented writers around the world, 
                or share your own creative works with our community.
            </p>
        </div>

        <!-- Featured Stories Grid -->
        <?php if (!empty($featuredStories)): ?>
            <div class="mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-2xl font-bold text-foreground">Featured Stories</h3>
                    <a href="browse.php" class="text-primary hover:underline">View All →</a>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($featuredStories as $s): ?>
                        <div class="bg-white rounded-lg shadow-md p-6 border hover:shadow-lg transition-shadow">
                            <h3 class="text-xl font-semibold mb-2">
                                <a href="story.php?id=<?php echo $s['id']; ?>" class="hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($s['title']); ?>
                                </a>
                            </h3>
                            <p class="text-secondary text-sm mb-3">
                                by <a href="author.php?id=<?php echo $s['user_id']; ?>" class="hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($s['author_name']); ?>
                                </a>
                            </p>
                            <p class="text-foreground mb-4 line-clamp-3">
                                <?php echo htmlspecialchars($s['description']); ?>
                            </p>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-secondary"><?php echo $s['genre']; ?> • <?php echo $s['chapter_count']; ?> chapters</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm text-secondary">❤️ <?php echo $s['like_count'] ?? 0; ?></span>
                                    <span class="text-sm text-secondary">👁️ <?php echo $s['view_count'] ?? 0; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Call to Action -->
        <div class="text-center bg-gray-50 rounded-lg p-8">
            <h3 class="text-2xl font-bold mb-4">Ready to Start Your Story?</h3>
            <p class="text-secondary mb-6">
                Join our community of writers and readers. Share your creativity with the world.
            </p>
            <div class="flex justify-center gap-4">
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                        Go to Dashboard
                    </a>
                    <!-- Updated browse button -->
                    <a href="browse.php" class="border border-primary text-primary px-6 py-3 rounded-lg hover:bg-primary hover:text-white transition-colors">
                        Browse Stories
                    </a>
                <?php else: ?>
                    <a href="auth/register.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                        Start Writing
                    </a>
                    <!-- Updated browse button -->
                    <a href="browse.php" class="border border-primary text-primary px-6 py-3 rounded-lg hover:bg-primary hover:text-white transition-colors">
                        Browse Stories
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-50 border-t mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="text-center text-secondary">
                <p>&copy; 2024 <?php echo APP_NAME; ?>. Built for storytellers.</p>
            </div>
        </div>
    </footer>

    <script src="js/app.js"></script>
</body>
</html>
