<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Pacifico&display=swap" rel="stylesheet">
    <!-- Include Lottie Web Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.7.6/lottie.min.js"></script>
    <style>
        /* General Styles */
        body {
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            min-height: 100vh;
            background-color: #121212; /* Dark gray or black background */
            font-family: 'Roboto', sans-serif;
            color: white;
            overflow: hidden;
        }

        .animation-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 66vh; /* Top 2/3 of the page */
            text-align: center;
        }

        /* Text Styling */
        .text {
            font-family: 'Pacifico', cursive;
            margin: 5px 0;
        }

        .text-ujjal {
            font-size: 36px;
            color: white;
            text-shadow: 2px 2px 5px rgba(0, 123, 255, 0.6); /* Bluish shadow */
        }

        .text-flour-mills {
            font-size: 24px;
            color: white;
            text-shadow: 2px 2px 5px rgba(255, 223, 0, 0.6); /* Yellowish shadow */
        }

        .text-since {
            font-size: 18px;
            color: white;
            text-shadow: 2px 2px 5px rgba(255, 165, 0, 0.6); /* Orangish shadow */
        }

        .lottie-container {
            width: 80%;
            height: 100%;
            margin: auto;
        }

        .button-container {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 33vh; /* Bottom 1/3 of the page */
        }

        /* Glassmorphed Login Button */
        .login-button {
            padding: 15px 30px;
            background: rgba(0, 123, 255, 0.2); /* Light blueish hue with transparency */
            border: 1px solid rgba(0, 123, 255, 0.3);
            color: white;
            font-size: 1.2rem;
            border-radius: 15px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease;
            backdrop-filter: blur(10px);
            text-decoration: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .login-button:hover {
            background: rgba(0, 123, 255, 0.4);
            transform: scale(1.05); /* Slight zoom effect on hover */
        }
    </style>
</head>
<body>
    <div class="animation-container">
        <!-- Lottie Animation Container -->
        <div class="lottie-container" id="lottie-animation"></div>
        <!-- Custom Texts -->
        <div class="text text-ujjal">Ujjal</div>
        <div class="text text-flour-mills">Flour Mills</div>
        <div class="text text-since">Since 1983</div>
    </div>
    
    <div class="button-container">
        <a href="login.php" class="login-button">Login</a>
    </div>

    <!-- Initialize Lottie Animation -->
    <script>
        // Load the Lottie animation
        lottie.loadAnimation({
            container: document.getElementById('lottie-animation'), // ID of the div where the animation will be rendered
            renderer: 'svg',
            loop: true,
            autoplay: true,
            path: 'greet.json' // Path to your Lottie JSON file
        });
    </script>
</body>
</html>
