<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Something went wrong - <?php echo defined('APP_NAME') ? APP_NAME : 'KMES'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-lg p-8 max-w-md text-center">
            <div class="text-6xl text-yellow-500 mb-4">⚠️</div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Something went wrong</h1>
            <p class="text-gray-600 mb-6">Our team has been notified. Please try again in a moment.</p>
            <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>/dashboard.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg inline-block">
                Return to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
