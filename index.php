<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hexabee</title>

    
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Sidebar -->
    <aside id="sidebar">
        <!-- Logo -->
        <a href="index.php" id="sidebarlogo">
            <img src="#" id="iconLogo" alt="logo.icon">
            <span>HEXABEE</span>
        </a>

        <!-- Navigation -->
        <nav id="sidebarNav">
            <a href="index.php" class="nav-item active">
                <img src="#" class="nav-icon" alt="dashboard.icon">
                <span>Dashboard</span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="#" class="nav-icon" alt="teams.icon">
                <span>My Teams</span>
            </a>

            <a href="projects.php" class="nav-item">
                <img src="#" class="nav-icon" alt="projects.icon">
                <span>Projects</span>
            </a>

            <a href="tasks.php" class="nav-item">
                <img src="#" class="nav-icon" alt="tasks.icon">
                <span>Tasks</span>
            </a>

            <a href="calendar.php" class="nav-item">
                <img src="#" class="nav-icon" alt="calendar.icon">
                <span>Calendar</span>
            </a>

            <a href="files.php" class="nav-item">
                <img src="#" class="nav-icon" alt="files.icon">
                <span>Files</span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="#" class="nav-icon" alt="members.icon">
                <span>Members</span>
            </a>
        </nav>
    </aside>

    <main id="mainContent">

        <!-- Top bar -->
        <header id="topbar">

            <form id="searchbar" action="search.php" method="GET"> <!-- TODO: search.php -->
                <button type="submit" aria-label="Search">Search</button>

                <input
                    type="search"
                    name="searchbar"
                    placeholder="Search teams, projects or tasks..."
                    aria-label="Search teams, projects or tasks">
            </form>

            <div id="topbarActions">

                <button id="notificationbutton" type="button"
                        aria-label="Notifications">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                        <path d="M10 21h4"></path>
                    </svg>
                    <span id="notificationdot"></span> <!-- TODO: if there is nostification will be this dot -->
                </button>

                <button id="profilebutton" type="button">
                    <span id="profileavatar"><img src="#" alt="icon" id="profileimg"></span>
                    <span id="profilename">Name</span> <!-- TODO: Name profile who sign in  -->

                    <svg id="chevron" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path d="m7 10 5 5 5-5"></path>
                    </svg>
                </button>

            </div>

        </header>


    </main>

</body>
</html>