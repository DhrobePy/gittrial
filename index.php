<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome</title>
    <link rel="stylesheet" href="style.css"> <!-- Add your styles here -->
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-8123164510749720"
     crossorigin="anonymous"></script>
</head>
<body>
    <div class="greeting-container">
        <div id="lottie-animation"></div> <!-- Lottie Animation Container -->
        <a href="login.php" class="login-button">Login</a>
    </div>
    
    <!-- Lottie Files Animation Script -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bodymovin/5.7.4/lottie.min.js"></script>
    <script>
        var animation = lottie.loadAnimation({
            container: document.getElementById('lottie-animation'),
            renderer: 'svg',
            loop: true,
            autoplay: true,
            path: 'greet.json' // Path to your lottie file
        });
    </script>
</body>
</html>
