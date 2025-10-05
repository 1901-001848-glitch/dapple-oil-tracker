<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>D'Apple Fried Chicken Binjai - Oil Change Tracking System</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts - Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #dc2626 0%, #fbbf24 100%);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .hover-scale {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .hover-scale:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        
        .animate-float {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .oil-drop {
            width: 60px;
            height: 80px;
            background: linear-gradient(180deg, #fbbf24 0%, #f59e0b 100%);
            border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%;
            position: relative;
            animation: float 3s ease-in-out infinite;
        }
        
        .oil-drop::before {
            content: '';
            position: absolute;
            top: 10px;
            left: 15px;
            width: 15px;
            height: 15px;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 50%;
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    
    <!-- Main Container -->
    <div class="max-w-4xl w-full">
        
        <!-- Hero Section -->
        <div class="text-center mb-12">
            <!-- Animated Logo -->
            <div class="flex justify-center mb-6">
                <img src="assets/logo.png" alt="D'Apple Fried Chicken Binjai Logo" class="h-32 md:h-40 animate-float">
            </div>
            
            <!-- Title -->
            <h1 class="text-5xl md:text-6xl font-bold text-white mb-4 tracking-tight">
                D'Apple Fried Chicken Binjai
            </h1>
            <p class="text-xl md:text-2xl text-white/90 font-light mb-2">
                Oil Change Tracking System
            </p>
            <p class="text-lg text-white/70 max-w-2xl mx-auto">
                Manage and monitor cooking oil changes efficiently for your restaurant operations
            </p>
        </div>
        
        <!-- Card Section -->
        <div class="glass-effect rounded-3xl p-8 md:p-12 hover-scale">
            
            <!-- Features Grid -->
            <div class="grid md:grid-cols-3 gap-6 mb-10">
                
                <!-- Feature 1 -->
                <div class="text-center">
                    <div class="bg-white/20 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                    </div>
                    <h3 class="text-white font-semibold text-lg mb-2">Track Changes</h3>
                    <p class="text-white/70 text-sm">Monitor all oil changes in real-time</p>
                </div>
                
                <!-- Feature 2 -->
                <div class="text-center">
                    <div class="bg-white/20 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-white font-semibold text-lg mb-2">Save Time</h3>
                    <p class="text-white/70 text-sm">Quick and efficient management</p>
                </div>
                
                <!-- Feature 3 -->
                <div class="text-center">
                    <div class="bg-white/20 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-white font-semibold text-lg mb-2">Analytics</h3>
                    <p class="text-white/70 text-sm">View insights and reports</p>
                </div>
                
            </div>
            
            <!-- CTA Button -->
            <div class="text-center">
                <a href="dashboard.php" class="inline-block bg-white text-red-600 font-semibold text-lg px-10 py-4 rounded-full hover:bg-yellow-50 transition-all duration-300 shadow-lg hover:shadow-2xl transform hover:scale-105">
                    Enter System
                    <svg class="inline-block w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                    </svg>
                </a>
                <p class="text-white/60 text-sm mt-4">No login required • Start tracking immediately</p>
            </div>
            
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-8">
            <p class="text-white/50 text-sm">
                © <?php echo date('Y'); ?> D'Apple Fried Chicken Binjai. All rights reserved.
            </p>
        </div>
        
    </div>
    
</body>
</html>
