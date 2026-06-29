# QuizLeo

QuizLeo is a PHP/MySQL web application for creating, managing, and taking online quizzes. Users can register, log in, create quizzes with questions, share quiz links, take quizzes, and view results and leaderboard information.

## Features
- User registration and login
- Quiz creation and editing
- Add, edit, and delete questions
- Quiz preview and sharing
- Quiz-taking flow with result tracking
- Leaderboard and user profile pages

## Tech Stack
- PHP
- MySQL
- HTML, CSS, and JavaScript
- XAMPP/WAMP/LAMP/MAMP for local development

## Requirements
- PHP 7.4 or higher
- MySQL database
- Apache web server
- XAMPP, WAMP, or similar local stack

## Setup Instructions
1. Place the project in your web server root, such as htdocs/quiz_leo.
2. Start Apache and MySQL.
3. Create a database named quizz and import the SQL file quizz.sql.
4. Update the database credentials in config/db.php if needed.
5. Open the project in your browser at http://localhost/quiz_leo.

## Project Structure
- config/ - Database and helper configuration
- handlers/ - Form and action handlers
- partials/ - Shared header and footer files
- assets/ - CSS and JavaScript files
- uploads/ - Uploaded files and media

## Notes
- The project uses a local MySQL configuration by default.
- For deployment, update the database connection details in config/db.php.

## License
This project is provided as-is for learning and development purposes.
