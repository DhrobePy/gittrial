<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-commerce Home Page</title>
    <!-- Tailwind CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <!-- Font Awesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        /* CSS for Slider Animations */
        @keyframes fade-in {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .animate-fade-in {
            animation: fade-in 1s ease-in-out forwards;
        }
        .delay-100 {
            animation-delay: 0.1s;
        }
        .delay-200 {
            animation-delay: 0.2s;
        }
    </style>
</head>
<body class="min-h-screen bg-gray-100 overflow-x-hidden">

    <!-- Header -->
    <header class="fixed top-0 w-full bg-white shadow-md z-50 flex items-center justify-between px-5 py-3">
        <button id="sidebarToggle" class="text-gray-800 text-2xl">
            <i class="fas fa-bars"></i>
        </button>
        <div class="text-center flex-grow">
            <h1 class="text-2xl font-bold">WEB</h1>
        </div>
        <div class="flex space-x-5">
            <button class="text-gray-800 text-2xl">
                <i class="fas fa-search"></i>
            </button>
            <button class="text-gray-800 text-2xl">
                <i class="fas fa-user"></i>
            </button>
            <button class="text-gray-800 text-2xl">
                <i class="fas fa-shopping-cart"></i>
            </button>
        </div>
    </header>

    <!-- Sidebar -->
    <div id="sidebar" class="fixed top-0 left-0 w-3/4 max-w-xs h-full bg-gray-800 text-white z-50 p-5 transform -translate-x-full transition-transform">
        <button id="closeSidebar" class="text-right text-white text-2xl mb-5">&times;</button>
        <h2 class="text-xl font-semibold mb-4">Sidebar Menu</h2>
        <ul>
            <li class="mb-4 cursor-pointer hover:text-gray-300">Category 1</li>
            <li class="mb-4 cursor-pointer hover:text-gray-300">Category 2</li>
            <li class="mb-4 cursor-pointer hover:text-gray-300">Category 3</li>
            <li class="mb-4 cursor-pointer hover:text-gray-300">Category 4</li>
        </ul>
    </div>

    <!-- Overlay for Sidebar -->
    <div id="sidebarOverlay" class="fixed top-0 left-0 w-full h-full bg-black opacity-50 z-40 hidden"></div>

    <!-- Image Slider -->
    <section class="container mx-auto mt-20 p-4 bg-gray-100 shadow-xl rounded-lg relative overflow-hidden">
        <div class="slide flex justify-center items-center h-96 relative">
            <?php 
            $sliderItems = [
                [
                    'name' => 'Switzerland',
                    'description' => 'Lorem ipsum dolor, sit amet consectetur adipisicing elit. Ab, eum!',
                    'image' => 'https://i.ibb.co/qCkd9jS/img1.jpg'
                ],
                [
                    'name' => 'Finland',
                    'description' => 'Lorem ipsum dolor, sit amet consectetur adipisicing elit. Ab, eum!',
                    'image' => 'https://i.ibb.co/jrRb11q/img2.jpg'
                ],
                [
                    'name' => 'Iceland',
                    'description' => 'Lorem ipsum dolor, sit amet consectetur adipisicing elit. Ab, eum!',
                    'image' => 'https://i.ibb.co/NSwVv8D/img3.jpg'
                ],
                [
                    'name' => 'Australia',
                    'description' => 'Lorem ipsum dolor, sit amet consectetur adipisicing elit. Ab, eum!',
                    'image' => 'https://i.ibb.co/Bq4Q0M8/img4.jpg'
                ],
            ];

            foreach ($sliderItems as $index => $item): ?>
                <div class="item absolute top-1/2 transform <?= $index == 0 ? '-translate-y-1/2 scale-105 left-0 w-full h-full rounded-lg shadow-lg' : 'opacity-0'; ?> transition-all duration-700 ease-in-out" style="background-image: url('<?= $item['image']; ?>'); background-size: cover; background-position: center;">
                    <?php if ($index == 0): ?>
                        <div class="content absolute top-1/2 left-10 transform -translate-y-1/2 text-white font-bold">
                            <div class="name text-4xl mb-2 animate-fade-in"><?= $item['name']; ?></div>
                            <div class="des mb-4 animate-fade-in delay-100"><?= $item['description']; ?></div>
                            <button class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg animate-fade-in delay-200">See More</button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Navigation Buttons -->
        <div class="button absolute bottom-5 w-full flex justify-center space-x-4">
            <button id="prevSlide" class="prev bg-gray-700 text-white w-10 h-10 rounded-full flex items-center justify-center hover:bg-gray-500 transition duration-300">
                <i class="fas fa-arrow-left"></i>
            </button>
            <button id="nextSlide" class="next bg-gray-700 text-white w-10 h-10 rounded-full flex items-center justify-center hover:bg-gray-500 transition duration-300">
                <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </section>

    <!-- Product Categories -->
    <section class="my-10 px-6">
        <?php for ($catIndex = 1; $catIndex <= 3; $catIndex++): ?>
            <div class="mb-10">
                <div class="bg-gray-300 text-black py-2 px-4 rounded-lg font-semibold text-lg mb-4">
                    Category <?php echo $catIndex; ?>
                </div>
                <div class="flex flex-wrap justify-center gap-6">
                    <?php for ($prodIndex = 1; $prodIndex <= 3; $prodIndex++): ?>
                        <div class="bg-white p-6 rounded-lg shadow-md text-center w-72">
                            <img src="https://via.placeholder.com/150" alt="Product <?php echo $prodIndex; ?>" class="w-full h-40 object-cover rounded-lg mb-4" />
                            <h3 class="text-lg font-bold mb-2">Product <?php echo $prodIndex; ?></h3>
                            <p class="text-gray-600">Special offer available now.</p>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endfor; ?>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white p-6 text-center mt-20">
        <div class="mb-4">
            <img src="https://via.placeholder.com/80" alt="Brand Logo" class="mx-auto mb-3" />
            <h2 class="text-2xl font-bold">Welcome to Our Store</h2>
            <p class="text-sm mt-2">
                Our mission is to provide you with the best shopping experience possible. Explore our
                wide range of products and enjoy unbeatable prices and quality.
            </p>
        </div>
        <p class="text-sm mt-4">&copy; 2024 Rupam E-commerce. All rights reserved.</p>
        <p class="text-sm">Contact Us: email@example.com | +123-456-7890</p>
    </footer>

    <!-- JavaScript for Sidebar and Slider -->
    <script>
        // Sidebar Toggle Functionality
        const sidebarToggle = document.getElementById('sidebarToggle');
        const closeSidebar = document.getElementById('closeSidebar');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.remove('hidden');
        });

        closeSidebar.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });

        // Slider Navigation
        const nextSlide = document.getElementById('nextSlide');
        const prevSlide = document.getElementById('prevSlide');
        const slideContainer = document.querySelector('.slide');

        nextSlide.addEventListener('click', function() {
            slideContainer.appendChild(slideContainer.firstElementChild);
        });

        prevSlide.addEventListener('click', function() {
            slideContainer.prepend(slideContainer.lastElementChild);
        });
    </script>

</body>
</html>