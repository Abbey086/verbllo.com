<?php
require_once 'config/config.php';
require_once 'classes/User.php';
require_once 'classes/Story.php';
require_once 'classes/Interaction.php';

$user = new User();
$story = new Story();
$interaction = new Interaction();

$isLoggedIn = $user->isLoggedIn();
$currentUser = $isLoggedIn ? $user->getCurrentUser() : null;

// Get filter parameters
$genre = $_GET['genre'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Get published stories
$stories = $story->getPublishedStories($limit, $offset, $genre ?: null);

foreach ($stories as &$s) {
    $s['like_count'] = $interaction->getStoryLikeCount($s['id']);
    $s['comment_count'] = $interaction->getCommentCount($s['id']);
}

// Available genres for filter
$genres = ['Fantasy', 'Romance', 'Mystery', 'Sci-Fi', 'Horror', 'Adventure', 'Drama', 'Comedy', 'Thriller', 'Historical'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Stories - <?php echo APP_NAME; ?></title>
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
                    <a href="index.php" class="text-2xl font-bold text-primary">Wrimo</a>
                </div>
                <div class="flex items-center gap-4">
                    <a href="browse.php" class="text-primary font-medium">Browse</a>
                    <?php if ($isLoggedIn): ?>
                        <a href="stories/create.php" class="text-secondary hover:text-primary transition-colors">Write</a>
                        <div class="relative group">
                            <button class="flex items-center gap-2 text-secondary hover:text-primary transition-colors">
                                <span><?php echo htmlspecialchars($currentUser['username']); ?></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all">
                                <a href="dashboard.php" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">Dashboard</a>
                                <a href="stories/manage.php" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">My Stories</a>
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

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-foreground">Discover Stories</h1>
            <p class="text-secondary mt-2">Explore amazing stories from talented writers around the world.</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow-md p-6 border mb-8">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-64">
                    <label for="search" class="block text-sm font-medium text-foreground mb-2">Search Stories</label>
                    <input 
                        type="text" 
                        id="search" 
                        name="search" 
                        value="<?php echo htmlspecialchars($search); ?>"
                        placeholder="Search by title, author, or description..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                    >
                </div>
                
                <div>
                    <label for="genre" class="block text-sm font-medium text-foreground mb-2">Genre</label>
                    <select 
                        id="genre" 
                        name="genre"
                        class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                    >
                        <option value="">All Genres</option>
                        <?php foreach ($genres as $g): ?>
                            <option value="<?php echo $g; ?>" <?php echo $genre === $g ? 'selected' : ''; ?>>
                                <?php echo $g; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button 
                    type="submit"
                    class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors"
                >
                    Search
                </button>
                
                <?php if ($genre || $search): ?>
                    <a href="browse.php" class="text-secondary hover:text-primary transition-colors px-3 py-2">
                        Clear Filters
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Stories Grid -->
        <?php if (empty($stories)): ?>
            <div class="text-center py-12">
                <div class="text-6xl text-gray-300 mb-4">📚</div>
                <h3 class="text-xl font-semibold text-foreground mb-2">No stories found</h3>
                <p class="text-secondary mb-6">
                    <?php if ($genre || $search): ?>
                        Try adjusting your search criteria or browse all stories.
                    <?php else: ?>
                        Be the first to publish a story on our platform!
                    <?php endif; ?>
                </p>
                <?php if ($isLoggedIn): ?>
                    <a href="stories/create.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                        Write the First Story
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-8">
                <?php foreach ($stories as $s): ?>
                    <div class="bg-white rounded-lg shadow-md border hover:shadow-lg transition-shadow">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-foreground mb-2 line-clamp-2">
                                <a href="story.php?id=<?php echo $s['id']; ?>" class="hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($s['title']); ?>
                                </a>
                            </h3>
                            
                            <p class="text-sm text-secondary mb-3">
                                by <a href="author.php?id=<?php echo $s['user_id']; ?>" class="hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($s['author_name']); ?>
                                </a>
                            </p>
                            
                            <p class="text-secondary text-sm mb-4 line-clamp-3">
                                <?php echo htmlspecialchars($s['description']); ?>
                            </p>
                            
                            <div class="flex items-center justify-between text-sm text-secondary mb-4">
                                <span class="bg-gray-100 px-2 py-1 rounded-full text-xs">
                                    <?php echo $s['genre']; ?>
                                </span>
                                <span><?php echo $s['chapter_count']; ?> chapters</span>
                            </div>
                            
                            <!-- Updated stats to show real interaction data -->
                            <div class="flex items-center justify-between text-sm text-secondary mb-4">
                                <span>❤️ <?php echo $s['like_count']; ?></span>
                                <span>💬 <?php echo $s['comment_count']; ?></span>
                                <span>👁️ <?php echo $s['view_count'] ?? 0; ?></span>
                            </div>
                            
                            <a href="story.php?id=<?php echo $s['id']; ?>" 
                               class="block w-full text-center bg-primary text-white py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                Read Story
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if (count($stories) === $limit): ?>
                <div class="flex justify-center">
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                Previous
                            </a>
                        <?php endif; ?>
                        
                        <span class="px-4 py-2 bg-primary text-white rounded-lg">
                            Page <?php echo $page; ?>
                        </span>
                        
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Next
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
