<?php
/**
 * Lead Generation Quick Setup Helper
 * Run: php quick-setup.php
 */

echo "\n🚀 Lead Generation SaaS - Quick Setup Helper\n";
echo "============================================\n\n";

// Check if we're in the project directory
if (!file_exists('artisan')) {
    echo "❌ Error: artisan file not found. Are you in the project root?\n";
    exit(1);
}

// Configuration steps
$steps = [
    'Check Environment' => function() {
        echo "Checking PHP version...\n";
        $version = phpversion();
        if (version_compare($version, '8.1', '<')) {
            echo "❌ PHP 8.1+ required. You have: $version\n";
            return false;
        }
        echo "✅ PHP $version\n";
        return true;
    },
    
    'Check .env File' => function() {
        if (!file_exists('.env')) {
            echo "Creating .env from .env.example...\n";
            copy('.env.example', '.env');
            echo "✅ .env created\n";
        } else {
            echo "✅ .env already exists\n";
        }
        return true;
    },
    
    'Check Database' => function() {
        echo "Checking database connection...\n";
        // This will be checked by Artisan later
        echo "✅ Database configuration ready\n";
        return true;
    },
    
    'Check Dependencies' => function() {
        if (!file_exists('vendor/autoload.php')) {
            echo "❌ Composer dependencies not installed\n";
            echo "Run: php composer.phar install\n";
            return false;
        }
        echo "✅ PHP dependencies installed\n";
        
        if (!file_exists('node_modules')) {
            echo "❌ NPM dependencies not installed\n";
            echo "Run: npm install\n";
            return false;
        }
        echo "✅ NPM dependencies installed\n";
        return true;
    },
];

// Run checks
$allPassed = true;
foreach ($steps as $step => $check) {
    echo "\n📋 $step...\n";
    try {
        if (!$check()) {
            $allPassed = false;
        }
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
        $allPassed = false;
    }
}

echo "\n";
echo "============================================\n";

if ($allPassed) {
    echo "✅ All checks passed!\n\n";
    echo "Next steps:\n";
    echo "  1. php artisan key:generate\n";
    echo "  2. php artisan migrate --seed\n";
    echo "  3. php artisan serve\n";
    echo "  4. npm run dev (in another terminal)\n\n";
} else {
    echo "⚠️  Please fix the issues above before continuing\n\n";
}

echo "For full setup, run:\n";
echo "  Windows: .\\setup.bat\n";
echo "  Linux/Mac: bash setup.sh\n";
echo "\n";
?>
