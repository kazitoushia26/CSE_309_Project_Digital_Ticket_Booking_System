<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Booking System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            height: 100vh;
            overflow: hidden;
            position: relative;
        }

        .background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(102, 126, 234, 0.7), rgba(118, 75, 162, 0.7)), 
                        url('https://images.unsplash.com/photo-1436491865332-7a61a109cc05?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2074&q=80');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            z-index: 1;
        }

        .container {
            position: relative;
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            z-index: 2;
            padding: 20px;
        }

        .title {
            color: white;
            font-size: 4.5rem;
            margin-bottom: 1rem;
            text-shadow: 3px 3px 8px rgba(0,0,0,0.8);
            font-weight: bold;
        }

        .subtitle {
            color: white;
            font-size: 1.6rem;
            margin-bottom: 3rem;
            text-shadow: 2px 2px 6px rgba(0,0,0,0.8);
            max-width: 600px;
            line-height: 1.5;
        }

        .button-group {
            display: flex;
            gap: 2rem;
            margin-top: 1rem;
        }

        .btn {
            padding: 1.3rem 3.5rem;
            font-size: 1.3rem;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.4);
        }

        .btn-login {
            background-color: rgba(255, 255, 255, 0.95);
            color: #2c3e50;
            border: 2px solid white;
        }

        .btn-register {
            background-color: rgba(231, 76, 60, 0.95);
            color: white;
            border: 2px solid #e74c3c;
        }

        .btn:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
        }

        .btn-login:hover {
            background-color: white;
        }

        .btn-register:hover {
            background-color: #e74c3c;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .title {
                font-size: 3rem;
            }
            
            .subtitle {
                font-size: 1.3rem;
                padding: 0 1.5rem;
            }
            
            .button-group {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .btn {
                padding: 1.1rem 2.8rem;
                font-size: 1.2rem;
            }
        }

        @media (max-width: 480px) {
            .title {
                font-size: 2.5rem;
            }
            
            .subtitle {
                font-size: 1.1rem;
            }
            
            .btn {
                padding: 1rem 2.5rem;
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Background with airplane image -->
    <div class="background"></div>

    <!-- Content -->
    <div class="container">
        <h1 class="title">Ticket Booking</h1>
        <p class="subtitle">Book your travel with ease. Fast, secure, and reliable ticket booking for all your journeys.</p>
        <div class="button-group">
            <a href="login.php" class="btn btn-login">Login</a>
            <a href="register.php" class="btn btn-register">Register</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const buttons = document.querySelectorAll('.btn');
            
            // Button hover effects
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.05)';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>