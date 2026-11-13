<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hexabee</title>

    
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/script.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <aside id="sidebar">
        <!-- Logo -->
        <a href="index.php" id="sidebarlogo">
            <img src="assets/logo.png" id="iconLogo" alt="logo.icon">
            <span>HEXABEE</span>
        </a>

        <!-- Navigation -->
        <nav id="sidebarNav">
            <a href="index.php" class="nav-item active">
                <img src="buttons/home_buttons.png" class="nav-icon" alt="dashboard">
                <span>Dashboard</span>
            </a>

            <a href="teams.php" class="nav-item">
                <img src="buttons/members.png" class="nav-icon" alt="teams">
                <span>My Teams</span>
            </a>

            <a href="projects.php" class="nav-item">
                <img src="buttons/projects.png" class="nav-icon" alt="projects">
                <span>Projects</span>
            </a>

            <a href="tasks.php" class="nav-item">
                <img src="buttons/tasks.png" class="nav-icon" alt="tasks">
                <span>Tasks</span>
            </a>

            <a href="calendar.php" class="nav-item">
                <img src="buttons/calendar.png" class="nav-icon" alt="calendar">
                <span>Calendar</span>
            </a>

            <a href="files.php" class="nav-item">
                <img src="buttons/files.png" class="nav-icon" alt="files">
                <span>Files</span>
            </a>

            <a href="members.php" class="nav-item">
                <img src="buttons/add_members.png" class="nav-icon" alt="add_members">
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

        </header>
        <!-- right panel - dashboard content -->

        <section id="dashboardContent">
            <h3 id="MainText">Good morning, Name!</h3> <!-- TODO: Name profile who sign in  -->
            <small id="SmallMainText">Here's what's happening with your teams today.</small>
            
            <div id="HeadContainer">
                <div class="HeadBox">
                    <div class="hexagon">
                        <img src="buttons/members.png" alt="teamicon">
                    </div>
                    <div class="TextBox">
                        <span><strong>3</strong></span> <!-- TODO: Number must be change dipend of number in sql-->
                        <span>Teams</span>
                        <small>you're in</small>
                    </div>
                </div>
                <div class="HeadBox">
                    <div class="hexagon">
                        <img src="buttons/projects.png" alt="projecticon">
                    </div>
                    <div class="TextBox">
                        <span><strong>5</strong></span> <!-- TODO: Number must be change dipend of number in sql-->
                        <span>Projects</span>
                        <small>active</small>
                    </div>
                </div>
                <div class="HeadBox">
                    <div class="hexagon">
                        <img src="buttons/tasks.png" alt="taskicon">
                    </div>
                    <div class="TextBox">
                        <span><strong>12</strong></span> <!-- TODO: Number must be change dipend of number in sql-->
                        <span>Tasks</span>
                        <small>to do</small>
                    </div>
                </div>
                <div class="HeadBox">
                    <div class="hexagon">
                        <img src="buttons/calendar.png" alt="deadlineicon">
                    </div>
                    <div class="TextBox">
                        <span><strong>2</strong></span> <!-- TODO: Number must be change dipend of number in sql-->
                        <span>Deadlines</span>
                        <small>this week</small>
                    </div>
                </div>
            </div>

            <div id="NewsContainer">

                <div class="NewsBox">

                    <div class="NewsBoxTopbar">
                        <strong>Recent Activity</strong>
                        <a href="#">View all ➜</a>
                    </div>

                    <div id="NewsActivityContainer">
                        <div class="NewsActivity"> <!-- TODO: Must be max 5 and if exist -->
                            <span class="Newsprofileavatar"><img src="#" alt="icon" class="Newsprofileimg"></span> 
                            <span class="NewsActivityText"><strong>Name</strong> Do something</span>
                            <small>2h ago</small>
                        </div>
                        <div class="NewsActivity">
                            <span class="Newsprofileavatar"><img src="#" alt="icon" class="Newsprofileimg"></span>
                            <span class="NewsActivityText"><strong>Name</strong> Do something</span>
                            <small>4h ago</small>
                        </div>
                        <div class="NewsActivity">
                            <span class="Newsprofileavatar"><img src="#" alt="icon" class="Newsprofileimg"></span>
                            <span class="NewsActivityText"><strong>Name</strong> Do something</span>
                            <small>6h ago</small>
                        </div>
                        <div class="NewsActivity">
                            <span class="Newsprofileavatar"><img src="#" alt="icon" class="Newsprofileimg"></span>
                            <span class="NewsActivityText"><strong>Name</strong> Do something</span>
                            <small>1d ago</small>
                        </div>
                        <div class="NewsActivity">
                            <span class="Newsprofileavatar"><img src="#" alt="icon" class="Newsprofileimg"></span>
                            <span class="NewsActivityText"><strong>Name</strong> Do something do do do do do do do do do</span>
                            <small>2d ago</small>
                        </div>
                    </div>

                </div>

                <div class="NewsBox">

                    <div class="NewsBoxTopbar">
                        <strong>Upcoming Deadlines</strong>
                        <a href="#">View all ➜</a>
                    </div>

                    <div id="NewsDeadlineContainer">

                        <div class="NewsDeadlineBox">
                            <span class="hexagonminiDeadline" id="hexagonminifirstDeadline"></span>
                            <div class="NewsDeadlineText">
                                <span>You must do something do do do do do</span>
                                <small>Hexabee</small>
                            </div>
                            <small>26 Oct</small>
                        </div>
                        

                    </div>

                </div>

                <div class="NewsBox">

                    <div class="NewsBoxTopbar">
                            <strong>My Teams</strong>
                            <a href="#">View all ➜</a>
                    </div>

                    <div id="NewsTeamsContainer">

                        <div class="NewsTeamsBox">

                                <div class="hexagonmini" id="hexagonminifirst">
                                    <img src="logo.jpg" alt="team">
                                </div>

                                <div class="NewsTeamsBoxText">
                                    <h5>Hexabee</h5>
                                    <small>4 members</small>
                                </div>

                                <a href="">➜</a>
                        </div>

                        <div class="NewsTeamsBox">
                                
                                <div class="hexagonmini"  id="hexagonminisecond">
                                    <img src="logo.jpg" alt="team">
                                </div>

                                <div class="NewsTeamsBoxText">
                                    <h5>Hexabee</h5>
                                    <small>4 members</small>
                                </div>

                                <a href="">➜</a>
                        </div>

                        <div class="NewsTeamsBox">
                                
                                <div class="hexagonmini"  id="hexagonminithird">
                                    <img src="logo.jpg" alt="team">
                                </div>

                                <div class="NewsTeamsBoxText">
                                    <h5>Hexabee</h5>
                                    <small>4 members</small>
                                </div>

                                <a href="">➜</a>
                        </div>

                    </div>

                </div>

            </div>

        </section>

        <aside id="rightPanel">

            <div id="topbarActions">

                <button id="notificationbutton" type="button" aria-label="Notifications">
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
                
            <section class="rightPanelCard">
                <h3>Calendar</h3>
                <p>Your upcoming events</p>
            </section>
        </aside>

    </main>

</body>
</html>
