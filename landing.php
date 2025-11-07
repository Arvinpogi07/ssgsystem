<?php
// Landing page for OMSC SSG Platform
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMSC SSG - Supreme Student Government</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/campus_logos.css" rel="stylesheet">
    <!-- Leaflet.js for OpenStreetMap -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Function to initialize the OpenStreetMap
        function initMindoroMap() {
            try {
                // Check if Leaflet is loaded
                if (typeof L === 'undefined') {
                    showMapFallback();
                    return;
                }
                
                // More accurate center of Occidental Mindoro
                const mindoroCenter = [13.4167, 121.25]; // Approximate center of Occidental Mindoro
                
                // Create map
                const map = L.map('mindoroGoogleMap').setView(mindoroCenter, 9);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 18
                }).addTo(map);
                
                // Custom blue icon for campus markers with fallback
                let blueIcon;
                try {
                    blueIcon = new L.Icon({
                        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png',
                        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
                        iconSize: [25, 41],
                        iconAnchor: [12, 41],
                        popupAnchor: [1, -34],
                        shadowSize: [41, 41]
                    });
                } catch (e) {
                    // Fallback to default icon if custom icon fails
                    blueIcon = new L.Icon.Default();
                }
                
                // Campus locations with more accurate coordinates
                const campuses = [
                    {
                        position: [13.1978, 121.2144], // Mamburao, Occidental Mindoro (capital)
                        title: 'Mamburao Campus',
                        description: 'Main campus located in the heart of Mamburao, the capital town of Occidental Mindoro.'
                    },
                    {
                        position: [13.5333, 120.9000], // Sablayan, Occidental Mindoro
                        title: 'Sablayan Campus',
                        description: 'Located in the coastal town of Sablayan, known for its beautiful beaches and fishing industry.'
                    },
                    {
                        position: [13.4333, 121.3167], // San Jose, Occidental Mindoro (former capital)
                        title: 'San Jose Campus',
                        description: 'Situated in San Jose, the former capital of Occidental Mindoro with rich historical significance.'
                    },
                    {
                        position: [13.3167, 121.1833], // Murtha, Occidental Mindoro
                        title: 'Murtha Campus',
                        description: 'Located in the barangay of Murtha, providing education to the local community.'
                    },
                    {
                        position: [13.3667, 121.2167], // Labangan, Occidental Mindoro
                        title: 'Labangan Campus',
                        description: 'Serving the agricultural community of Labangan with technical and vocational programs.'
                    },
                    {
                        position: [13.8500, 120.1167], // Lubang, Occidental Mindoro (island)
                        title: 'Lubang Campus',
                        description: 'Island campus serving the community of Lubang with maritime and fisheries programs.'
                    }
                ];
                
                // Add markers for each campus with blue icons
                campuses.forEach(function(campus) {
                    const marker = L.marker(campus.position, {icon: blueIcon}).addTo(map);
                    
                    // Add popup
                    marker.bindPopup(`
                        <div style="min-width: 200px;">
                            <h6>${campus.title}</h6>
                            <p>${campus.description}</p>
                            <a href="register.php" class="btn btn-primary btn-sm">Register</a>
                        </div>
                    `);
                });
            } catch (error) {
                showMapFallback();
            }
        }
        
        function showMapFallback() {
            // Fallback if map fails to load
            const mapContainer = document.getElementById('mindoroGoogleMap');
            if (mapContainer) {
                mapContainer.innerHTML = `
                    <div class="d-flex flex-column justify-content-center align-items-center h-100 text-muted p-4">
                        <i class="fas fa-map-marked-alt fa-3x mb-3"></i>
                        <h5>Interactive Campus Map</h5>
                        <p>This map shows the locations of all Occidental Mindoro State College campuses.</p>
                        <p class="small">Using OpenStreetMap (completely free, no API key required)</p>
                    </div>
                `;
            }
        }
        
        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Small delay to ensure Leaflet is loaded
            setTimeout(function() {
                initMindoroMap();
            }, 100);
        });
    </script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        .hero-section {
            height: 100vh;
            color: white;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://mimaropa.ched.gov.ph/wp-content/uploads/2023/05/Watch-Video-Thumbnail-Link-Video-HL-1536x864.png') no-repeat center center;
            background-size: cover;
            filter: blur(3px);
            transform: scale(1.05);
            z-index: -1;
        }
        
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: -1;
        }
        
        .campus-card {
            transition: all 0.3s ease;
            height: 100%;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .campus-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #6a11cb;
        }
        
        .transition-section {
            padding: 100px 0;
            background: #f8f9fa;
        }
        
        .feature-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .btn-explore {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
            padding: 12px 30px;
            font-weight: bold;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        
        .btn-explore:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(106, 17, 203, 0.3);
        }
        
        .btn-register {
            background: transparent;
            border: 2px solid white;
            color: white;
            padding: 12px 30px;
            font-weight: bold;
            border-radius: 50px;
            transition: all 0.3s ease;
            margin-left: 15px;
        }
        
        .btn-register:hover {
            background: white;
            color: #6a11cb;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .campus-grid {
            perspective: 1000px;
        }
        
        .campus-animation {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }
        
        .fade-in.appear {
            opacity: 1;
            transform: translateY(0);
        }
        
        .logo-placeholder {
            width: 100px;
            height: 100px;
            background: #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: #6a11cb;
            font-size: 2rem;
        }
        .campus-logo-container { position: relative; }
        .campus-logo-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            display: none; /* hidden until loaded */
            box-shadow: 0 6px 12px rgba(0,0,0,.08);
        }
        .campus-logo-container.has-logo .campus-logo-placeholder { display: none; }
        .campus-logo-container.has-logo .campus-logo-img { display: block; margin: 0 auto 20px; }
        /* Bottom scrolling campuses ticker */
        .campus-ticker-wrapper {
            background: #ffffff;
            border-top: 1px solid #e9ecef;
            border-bottom: 1px solid #e9ecef;
            padding: 16px 0;
            overflow: hidden;
        }
        .campus-ticker {
            display: flex;
            gap: 32px;
            white-space: nowrap;
            will-change: transform;
            animation: tickerMove 30s linear infinite;
        }
        .campus-ticker:hover { animation-play-state: paused; }
        .campus-chip {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 999px;
            padding: 8px 16px;
            box-shadow: 0 2px 6px rgba(0,0,0,.04);
        }
        .campus-ticker-img {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        /* Mindoro Map Styles */
        #mindoroGoogleMap {
            border: 1px solid #e0e0e0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-radius: 15px;
            background: #f8f9fa;
        }
        
        /* Leaflet map overrides */
        #mindoroGoogleMap .leaflet-container {
            border-radius: 15px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .campus-marker {
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        .campus-marker:hover {
            transform: scale(1.2);
        }
        
        .campus-info-panel {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: none;
        }
        
        .campus-info-panel.visible {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Adjust ticker speed */
        .campus-ticker {
            animation-duration: 25s;
        }
        @keyframes tickerMove {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        
        /* Adjust ticker speed */
        .campus-ticker {
            animation-duration: 25s;
        }
        /* Floating gradient orbs for flair */
        .bg-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: .45;
            z-index: 0;
        }
        .orb-1 { width: 280px; height: 280px; background: radial-gradient(circle at 30% 30%, #ff7ee2, #6a11cb); top: -60px; right: -60px; }
        .orb-2 { width: 220px; height: 220px; background: radial-gradient(circle at 30% 30%, #48c6ef, #6f86d6); bottom: 10%; left: -80px; }
        .orb-3 { width: 180px; height: 180px; background: radial-gradient(circle at 30% 30%, #ffd33d, #ff7a59); top: 30%; left: 40%; }
        .stats-section {
            background: linear-gradient(180deg, #ffffff 0%, #f7f9ff 100%);
            padding: 80px 0;
            position: relative;
            overflow: hidden;
        }
        .stat-card {
            background: #fff;
            border: 1px solid #eef2ff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(31, 38, 135, 0.08);
            padding: 30px 20px;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .stat-card:hover { transform: translateY(-6px); box-shadow: 0 14px 40px rgba(31,38,135,.12); }
        .stat-icon { font-size: 2rem; color: #6a11cb; }
        .stat-number { font-size: 2.25rem; font-weight: 800; letter-spacing: .5px; }
        .scroll-top { position: fixed; right: 18px; bottom: 90px; width: 44px; height: 44px; border-radius: 50%; display: none; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(0,0,0,.15); z-index: 1040; }
        .suggested-feature-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            height: 100%;
        }
        .suggested-feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .suggested-feature-icon {
            font-size: 2rem;
            margin-bottom: 15px;
            color: #2575fc;
        }
        /* OMSC Logo styles */
        .omsc-logo {
            max-width: 120px;
            height: auto;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-background"></div>
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 fade-in">
                    <h1 class="display-3 fw-bold mb-4">Supreme Student <br>Government</h1>
                    <p class="lead mb-4">Empowering student leaders across all campuses of Occidental Mindoro State College</p>
                    <div class="d-flex flex-wrap">
                        <a href="login.php" class="btn btn-explore btn-lg text-white mb-2 mb-md-0">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                        <a href="register.php" class="btn btn-register btn-lg ms-md-3 mb-2 mb-md-0">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center campus-animation">
                    <img src="https://www.omsc.edu.ph/images/omsc.logo.png" alt="OMSC Logo" class="omsc-logo">
                    <h2 class="mt-4">Occidental Mindoro State College</h2>
                </div>
            </div>
        </div>
    </section>

    
    <section class="campus-ticker-wrapper">
        <div class="container-fluid">
            <div class="campus-ticker" aria-label="Campuses ticker">
                <span class="campus-chip">
                    <img src="https://scontent.fcrk3-4.fna.fbcdn.net/v/t39.30808-1/494057767_1255591243241319_6750344622679937091_n.jpg?stp=c93.22.390.389a_dst-jpg_s200x200_tt6&_nc_cat=109&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeEm3dC3ENUkyFT01UR3yPAKzfZ7BYcEBibN9nsFhwQGJuugNZRM5sox86tURQ1PF5tZueMLjAX7wEgKvHxqu93e&_nc_ohc=yM71i-B6wjIQ7kNvwEUC0aE&_nc_oc=Admuok0S69XsDlBffhDMQH6opv-5HRa3C3Btsq6wlwHMJ-gu8piLUcnxbRFUGrlAeSQ&_nc_zt=24&_nc_ht=scontent.fcrk3-4.fna&_nc_gid=G-dFDLO3GqJ_qxrWu0yy8Q&oh=00_AfirTq_gitfX8BeuTNAJV2Caz7_ovCFrRAQLpFHwkmj9gg&oe=6911442F" alt="Mamburao Campus" class="campus-ticker-img">
                    <span>Mamburao Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.S6w-fmPfpvMR9oKeg3iK8QHaHa?rs=1&pid=ImgDetMain&o=7&rm=3" alt="Sablayan Campus" class="campus-ticker-img">
                    <span>Sablayan Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fmnl3-4.fna.fbcdn.net/v/t39.30808-6/561693422_1361433769325865_5164458247218377889_n.jpg?_nc_cat=104&ccb=1-7&_nc_sid=6ee11a&_nc_eui2=AeGFfgR9m2sAiIdj_sYjpSoDxLsy3C6OchLEuzLcLo5yEgGWLBDpS808dJUBVh407n2IS5A01USRHX_x0XOPK_8-&_nc_ohc=F08I-R2m0hcQ7kNvwF9aP68&_nc_oc=AdnBQenyCHGpKUHpR3y5_NEm7pAFZ-8RH246N3sVCjpzfu_5DG1_3jkEzQQxSsp2aLE&_nc_zt=23&_nc_ht=scontent.fmnl3-4.fna&_nc_gid=g96KrhFqsG2mnO_0KL4LyQ&oh=00_Afgfv1abeWVsOH96uqryS_LlnNaoLTDaw_L7r-Jo6P-DHg&oe=690FD0BF" alt="San Jose Campus" class="campus-ticker-img">
                    <span>San Jose Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t39.30808-1/475267949_1048847640590951_9100717788278200365_n.jpg?stp=dst-jpg_s200x200_tt6&_nc_cat=103&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeE45fhm_wq7rBj9ogJokex4F7SLVB8P7ZYXtItUHw_tlvyyYTW3SMf9YcaaRfGwWdotZrb1TXvOsGU3zZYotXPu&_nc_ohc=TOdGX5T3XhEQ7kNvwE4CuXl&_nc_oc=Adn3TzJDtTVc8Xpd0O6oEBvWe21p4qYzFkBV_uzXTfptiSiAH2LdROeSCBuWPBmnTEc&_nc_zt=24&_nc_ht=scontent.fcrk3-2.fna&_nc_gid=dUIVs_j_L8aLSt1M3COqNw&oh=00_AfjKT8gYAxhdDUz56gCajgxok4WJY2PsckkeSqOVss_cWQ&oe=69111B1C" alt="Murtha Campus" class="campus-ticker-img">
                    <span>Murtha Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fmnl3-3.fna.fbcdn.net/v/t39.30808-6/306639806_214919570862278_2412763807152014118_n.png?_nc_cat=111&ccb=1-7&_nc_sid=6ee11a&_nc_eui2=AeFARzYLyVc-c24c4Ttn4s3Q6uI6NiYuId3q4jo2Ji4h3Q0UC3ZB3XjEy_ZTiRSrEzJIo0rDnNdemGBs0ZTjyBws&_nc_ohc=YkAj_ruOHdsQ7kNvwGjYZbO&_nc_oc=AdmWJbL8gDI78oYYZ-Nj56YlUdCBILH85A8xPItB0ZDRxtEq90hy4_uudaQ28frzvZI&_nc_zt=23&_nc_ht=scontent.fmnl3-3.fna&_nc_gid=NEojcxRdjsWbzW_DtZJ1Og&oh=00_Afj4hqCldSUz_DBSNVvwRClhLJh_CFcglu596q3kJpchTg&oe=690FD451" alt="Labangan Campus" class="campus-ticker-img">
                    <span>Labangan Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t39.30808-1/307744035_109950305201651_1127935275233025746_n.jpg?stp=dst-jpg_s200x200_tt6&_nc_cat=103&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeF7nVBj-y1GDvwu02TOOSSanXil-r2TWc6deKX6vZNZzr7-uBQ8srREmimfwYNjqAM2_JQf_y02Hw3rQCPfecBx&_nc_ohc=cqmPU_HLgdUQ7kNvwF5ve5V&_nc_oc=AdkG8z262YmDijcGo1gJG34OkzNh0OImTbGcuBr_VOxME_XoeIxITxyUp75hdIQ7ui4&_nc_zt=24&_nc_ht=scontent.fcrk3-2.fna&_nc_gid=AqsJkCQebRoxR-cQ_1G_Uw&oh=00_AfgaBBuR4Nc6zk5BvzlC8wVcw8atiDbMmdnAMd3msTqzqA&oe=6911272F" alt="Lubang Campus" class="campus-ticker-img">
                    <span>Lubang Campus</span>
                </span>
                <!-- duplicate list for seamless loop -->
                <span class="campus-chip">
                    <img src="https://scontent.fcrk3-4.fna.fbcdn.net/v/t39.30808-1/494057767_1255591243241319_6750344622679937091_n.jpg?stp=c93.22.390.389a_dst-jpg_s200x200_tt6&_nc_cat=109&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeEm3dC3ENUkyFT01UR3yPAKzfZ7BYcEBibN9nsFhwQGJuugNZRM5sox86tURQ1PF5tZueMLjAX7wEgKvHxqu93e&_nc_ohc=yM71i-B6wjIQ7kNvwEUC0aE&_nc_oc=Admuok0S69XsDlBffhDMQH6opv-5HRa3C3Btsq6wlwHMJ-gu8piLUcnxbRFUGrlAeSQ&_nc_zt=24&_nc_ht=scontent.fcrk3-4.fna&_nc_gid=G-dFDLO3GqJ_qxrWu0yy8Q&oh=00_AfirTq_gitfX8BeuTNAJV2Caz7_ovCFrRAQLpFHwkmj9gg&oe=6911442F" alt="Mamburao Campus" class="campus-ticker-img">
                    <span>Mamburao Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://tse3.mm.bing.net/th/id/OIP.S6w-fmPfpvMR9oKeg3iK8QHaHa?rs=1&pid=ImgDetMain&o=7&rm=3" alt="Sablayan Campus" class="campus-ticker-img">
                    <span>Sablayan Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fmnl3-4.fna.fbcdn.net/v/t39.30808-6/561693422_1361433769325865_5164458247218377889_n.jpg?_nc_cat=104&ccb=1-7&_nc_sid=6ee11a&_nc_eui2=AeGFfgR9m2sAiIdj_sYjpSoDxLsy3C6OchLEuzLcLo5yEgGWLBDpS808dJUBVh407n2IS5A01USRHX_x0XOPK_8-&_nc_ohc=F08I-R2m0hcQ7kNvwF9aP68&_nc_oc=AdnBQenyCHGpKUHpR3y5_NEm7pAFZ-8RH246N3sVCjpzfu_5DG1_3jkEzQQxSsp2aLE&_nc_zt=23&_nc_ht=scontent.fmnl3-4.fna&_nc_gid=g96KrhFqsG2mnO_0KL4LyQ&oh=00_Afgfv1abeWVsOH96uqryS_LlnNaoLTDaw_L7r-Jo6P-DHg&oe=690FD0BF" alt="San Jose Campus" class="campus-ticker-img">
                    <span>San Jose Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t39.30808-1/475267949_1048847640590951_9100717788278200365_n.jpg?stp=dst-jpg_s200x200_tt6&_nc_cat=103&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeE45fhm_wq7rBj9ogJokex4F7SLVB8P7ZYXtItUHw_tlvyyYTW3SMf9YcaaRfGwWdotZrb1TXvOsGU3zZYotXPu&_nc_ohc=TOdGX5T3XhEQ7kNvwE4CuXl&_nc_oc=Adn3TzJDtTVc8Xpd0O6oEBvWe21p4qYzFkBV_uzXTfptiSiAH2LdROeSCBuWPBmnTEc&_nc_zt=24&_nc_ht=scontent.fcrk3-2.fna&_nc_gid=dUIVs_j_L8aLSt1M3COqNw&oh=00_AfjKT8gYAxhdDUz56gCajgxok4WJY2PsckkeSqOVss_cWQ&oe=69111B1C" alt="Murtha Campus" class="campus-ticker-img">
                    <span>Murtha Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fmnl3-3.fna.fbcdn.net/v/t39.30808-6/306639806_214919570862278_2412763807152014118_n.png?_nc_cat=111&ccb=1-7&_nc_sid=6ee11a&_nc_eui2=AeFARzYLyVc-c24c4Ttn4s3Q6uI6NiYuId3q4jo2Ji4h3Q0UC3ZB3XjEy_ZTiRSrEzJIo0rDnNdemGBs0ZTjyBws&_nc_ohc=YkAj_ruOHdsQ7kNvwGjYZbO&_nc_oc=AdmWJbL8gDI78oYYZ-Nj56YlUdCBILH85A8xPItB0ZDRxtEq90hy4_uudaQ28frzvZI&_nc_zt=23&_nc_ht=scontent.fmnl3-3.fna&_nc_gid=NEojcxRdjsWbzW_DtZJ1Og&oh=00_Afj4hqCldSUz_DBSNVvwRClhLJh_CFcglu596q3kJpchTg&oe=690FD451" alt="Labangan Campus" class="campus-ticker-img">
                    <span>Labangan Campus</span>
                </span>
                <span class="campus-chip">
                    <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t39.30808-1/307744035_109950305201651_1127935275233025746_n.jpg?stp=dst-jpg_s200x200_tt6&_nc_cat=103&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeF7nVBj-y1GDvwu02TOOSSanXil-r2TWc6deKX6vZNZzr7-uBQ8srREmimfwYNjqAM2_JQf_y02Hw3rQCPfecBx&_nc_ohc=cqmPU_HLgdUQ7kNvwF5ve5V&_nc_oc=AdkG8z262YmDijcGo1gJG34OkzNh0OImTbGcuBr_VOxME_XoeIxITxyUp75hdIQ7ui4&_nc_zt=24&_nc_ht=scontent.fcrk3-2.fna&_nc_gid=AqsJkCQebRoxR-cQ_1G_Uw&oh=00_AfgaBBuR4Nc6zk5BvzlC8wVcw8atiDbMmdnAMd3msTqzqA&oe=6911272F" alt="Lubang Campus" class="campus-ticker-img">
                    <span>Lubang Campus</span>
                </span>
            </div>
        </div>
    </section>

    <!-- Campuses Section -->
    <section class="transition-section">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center fade-in">
                    <h2 class="display-4 fw-bold mb-3">Our Campuses</h2>
                    <p class="lead">Serving students across multiple locations in Occidental Mindoro</p>
                </div>
            </div>
            
            <div class="row campus-grid">
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card campus-card h-100">
                        <div class="card-body text-center p-4">
                            <div class="campus-logo-container" id="logo-mamburao">
                                <img src="https://scontent.fcrk3-4.fna.fbcdn.net/v/t39.30808-1/494057767_1255591243241319_6750344622679937091_n.jpg?stp=c93.22.390.389a_dst-jpg_s200x200_tt6&_nc_cat=109&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeEm3dC3ENUkyFT01UR3yPAKzfZ7BYcEBibN9nsFhwQGJuugNZRM5sox86tURQ1PF5tZueMLjAX7wEgKvHxqu93e&_nc_ohc=yM71i-B6wjIQ7kNvwEUC0aE&_nc_oc=Admuok0S69XsDlBffhDMQH6opv-5HRa3C3Btsq6wlwHMJ-gu8piLUcnxbRFUGrlAeSQ&_nc_zt=24&_nc_ht=scontent.fcrk3-4.fna&_nc_gid=G-dFDLO3GqJ_qxrWu0yy8Q&oh=00_AfirTq_gitfX8BeuTNAJV2Caz7_ovCFrRAQLpFHwkmj9gg&oe=6911442F" alt="Mamburao Campus" class="campus-logo-img" onload="this.parentElement.classList.add('has-logo')" onerror="this.remove()">
                                <div class="campus-logo-placeholder">
                                    <i class="fas fa-landmark"></i>
                                </div>
                            </div>
                            <h4 class="campus-name">Mamburao Campus</h4>
                            <p class="campus-description">Main campus located in the heart of Mamburao, the capital town of Occidental Mindoro.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card campus-card h-100">
                        <div class="card-body text-center p-4">
                            <div class="campus-logo-container" id="logo-sablayan">
                                <img src="https://tse3.mm.bing.net/th/id/OIP.S6w-fmPfpvMR9oKeg3iK8QHaHa?rs=1&pid=ImgDetMain&o=7&rm=3" alt="Sablayan Campus" class="campus-logo-img" onload="this.parentElement.classList.add('has-logo')" onerror="this.remove()">
                                <div class="campus-logo-placeholder">
                                    <i class="fas fa-mountain"></i>
                                </div>
                            </div>
                            <h4 class="campus-name">Sablayan Campus</h4>
                            <p class="campus-description">Located in the coastal town of Sablayan, known for its beautiful beaches and fishing industry.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card campus-card h-100">
                        <div class="card-body text-center p-4">
                            <div class="campus-logo-container" id="logo-sanjose">
                                <img src="https://scontent.fmnl3-4.fna.fbcdn.net/v/t39.30808-6/561693422_1361433769325865_5164458247218377889_n.jpg?_nc_cat=104&ccb=1-7&_nc_sid=6ee11a&_nc_eui2=AeGFfgR9m2sAiIdj_sYjpSoDxLsy3C6OchLEuzLcLo5yEgGWLBDpS808dJUBVh407n2IS5A01USRHX_x0XOPK_8-&_nc_ohc=F08I-R2m0hcQ7kNvwF9aP68&_nc_oc=AdnBQenyCHGpKUHpR3y5_NEm7pAFZ-8RH246N3sVCjpzfu_5DG1_3jkEzQQxSsp2aLE&_nc_zt=23&_nc_ht=scontent.fmnl3-4.fna&_nc_gid=g96KrhFqsG2mnO_0KL4LyQ&oh=00_Afgfv1abeWVsOH96uqryS_LlnNaoLTDaw_L7r-Jo6P-DHg&oe=690FD0BF" alt="San Jose Campus" class="campus-logo-img" onload="this.parentElement.classList.add('has-logo')" onerror="this.remove()">
                                <div class="campus-logo-placeholder">
                                    <i class="fas fa-church"></i>
                                </div>
                            </div>
                            <h4 class="campus-name">San Jose Campus</h4>
                            <p class="campus-description">Situated in San Jose, the former capital of Occidental Mindoro with rich historical significance.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card campus-card h-100">
                        <div class="card-body text-center p-4">
                            <div class="campus-logo-container" id="logo-murtha">
                                <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t39.30808-1/475267949_1048847640590951_9100717788278200365_n.jpg?stp=dst-jpg_s200x200_tt6&_nc_cat=103&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeE45fhm_wq7rBj9ogJokex4F7SLVB8P7ZYXtItUHw_tlvyyYTW3SMf9YcaaRfGwWdotZrb1TXvOsGU3zZYotXPu&_nc_ohc=TOdGX5T3XhEQ7kNvwE4CuXl&_nc_oc=Adn3TzJDtTVc8Xpd0O6oEBvWe21p4qYzFkBV_uzXTfptiSiAH2LdROeSCBuWPBmnTEc&_nc_zt=24&_nc_ht=scontent.fcrk3-2.fna&_nc_gid=dUIVs_j_L8aLSt1M3COqNw&oh=00_AfjKT8gYAxhdDUz56gCajgxok4WJY2PsckkeSqOVss_cWQ&oe=69111B1C" alt="Murtha Campus" class="campus-logo-img" onload="this.parentElement.classList.add('has-logo')" onerror="this.remove()">
                                <div class="campus-logo-placeholder">
                                    <i class="fas fa-water"></i>
                                </div>
                            </div>
                            <h4 class="campus-name">Murtha Campus</h4>
                            <p class="campus-description">Located in the barangay of Murtha, providing education to the local community.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card campus-card h-100">
                        <div class="card-body text-center p-4">
                            <div class="campus-logo-container" id="logo-labangan">
                                <img src="https://scontent.fmnl3-3.fna.fbcdn.net/v/t39.30808-6/306639806_214919570862278_2412763807152014118_n.png?_nc_cat=111&ccb=1-7&_nc_sid=6ee11a&_nc_eui2=AeFARzYLyVc-c24c4Ttn4s3Q6uI6NiYuId3q4jo2Ji4h3Q0UC3ZB3XjEy_ZTiRSrEzJIo0rDnNdemGBs0ZTjyBws&_nc_ohc=YkAj_ruOHdsQ7kNvwGjYZbO&_nc_oc=AdmWJbL8gDI78oYYZ-Nj56YlUdCBILH85A8xPItB0ZDRxtEq90hy4_uudaQ28frzvZI&_nc_zt=23&_nc_ht=scontent.fmnl3-3.fna&_nc_gid=NEojcxRdjsWbzW_DtZJ1Og&oh=00_Afj4hqCldSUz_DBSNVvwRClhLJh_CFcglu596q3kJpchTg&oe=690FD451" alt="Labangan Campus" class="campus-logo-img" onload="this.parentElement.classList.add('has-logo')" onerror="this.remove()">
                                <div class="campus-logo-placeholder">
                                    <i class="fas fa-seedling"></i>
                                </div>
                            </div>
                            <h4 class="campus-name">Labangan Campus</h4>
                            <p class="campus-description">Serving the agricultural community of Labangan with technical and vocational programs.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card campus-card h-100">
                        <div class="card-body text-center p-4">
                            <div class="campus-logo-container" id="logo-lubang">
                                <img src="https://scontent.fcrk3-2.fna.fbcdn.net/v/t39.30808-1/307744035_109950305201651_1127935275233025746_n.jpg?stp=dst-jpg_s200x200_tt6&_nc_cat=103&ccb=1-7&_nc_sid=2d3e12&_nc_eui2=AeF7nVBj-y1GDvwu02TOOSSanXil-r2TWc6deKX6vZNZzr7-uBQ8srREmimfwYNjqAM2_JQf_y02Hw3rQCPfecBx&_nc_ohc=cqmPU_HLgdUQ7kNvwF5ve5V&_nc_oc=AdkG8z262YmDijcGo1gJG34OkzNh0OImTbGcuBr_VOxME_XoeIxITxyUp75hdIQ7ui4&_nc_zt=24&_nc_ht=scontent.fcrk3-2.fna&_nc_gid=AqsJkCQebRoxR-cQ_1G_Uw&oh=00_AfgaBBuR4Nc6zk5BvzlC8wVcw8atiDbMmdnAMd3msTqzqA&oe=6911272F" alt="Lubang Campus" class="campus-logo-img" onload="this.parentElement.classList.add('has-logo')" onerror="this.remove()">
                                <div class="campus-logo-placeholder">
                                    <i class="fas fa-ship"></i>
                                </div>
                            </div>
                            <h4 class="campus-name">Lubang Campus</h4>
                            <p class="campus-description">Island campus serving the community of Lubang with maritime and fisheries programs.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mindoro Campuses Map Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center fade-in">
                    <h2 class="display-4 fw-bold mb-3">Mindoro Campuses Map</h2>
                    <p class="lead">Explore the locations of all Occidental Mindoro State College campuses across the province</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-0">
                            <!-- Google Maps Container -->
                            <div id="mindoroGoogleMap" style="width: 100%; height: 500px; border-radius: 15px; overflow: hidden;"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-8 mx-auto">
                    <div class="campus-list">
                        <h5 class="mb-3">Campus Locations:</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-2" style="width: 15px; height: 15px; background-color: #6a11cb; border-radius: 50%;"></div>
                                    <strong>Mamburao Campus</strong> - Mamburao, Occidental Mindoro
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-2" style="width: 15px; height: 15px; background-color: #6a11cb; border-radius: 50%;"></div>
                                    <strong>Sablayan Campus</strong> - Sablayan, Occidental Mindoro
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-2" style="width: 15px; height: 15px; background-color: #6a11cb; border-radius: 50%;"></div>
                                    <strong>San Jose Campus</strong> - San Jose, Occidental Mindoro
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-2" style="width: 15px; height: 15px; background-color: #6a11cb; border-radius: 50%;"></div>
                                    <strong>Murtha Campus</strong> - Murtha, Occidental Mindoro
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-2" style="width: 15px; height: 15px; background-color: #6a11cb; border-radius: 50%;"></div>
                                    <strong>Labangan Campus</strong> - Labangan, Occidental Mindoro
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-2" style="width: 15px; height: 15px; background-color: #6a11cb; border-radius: 50%;"></div>
                                    <strong>Lubang Campus</strong> - Lubang, Occidental Mindoro (Island Campus)
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center fade-in">
                    <h2 class="display-4 fw-bold mb-3">Platform Features</h2>
                    <p class="lead">Designed to streamline student governance across all campuses</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4 fade-in">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="feature-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h5>Document Management</h5>
                        <p>Submit, review, and track documents with our streamlined workflow system.</p>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4 fade-in">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="feature-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <h5>Announcements</h5>
                        <p>Stay informed with important updates and announcements from SSG leadership.</p>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4 fade-in">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="feature-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h5>Chat Support</h5>
                        <p>Connect directly with SSG officers and administrators through our chat system.</p>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4 fade-in">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="feature-icon">
                            <i class="fas fa-robot"></i>
                        </div>
                        <h5>AI Assistance</h5>
                        <p>Get suggestions for improving your documents with our AI-powered analysis.</p>
                    </div>
                </div>
            </div>
            
            <div class="row mt-5">
                <div class="col-12 text-center fade-in">
                    <a href="login.php" class="btn btn-explore btn-lg text-white">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to Portal
                    </a>
                    <a href="register.php" class="btn btn-register btn-lg text-white ms-3">
                        <i class="fas fa-user-plus me-2"></i>Register Account
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Suggested Features Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12 text-center fade-in">
                    <h2 class="display-4 fw-bold mb-3">Suggested Future Features</h2>
                    <p class="lead">Planned enhancements to further improve the student experience</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card suggested-feature-card h-100 text-center p-4">
                        <div class="suggested-feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h5>Mobile Application</h5>
                        <p>Native mobile apps for iOS and Android to access the platform on the go.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card suggested-feature-card h-100 text-center p-4">
                        <div class="suggested-feature-icon">
                            <i class="fas fa-vote-yea"></i>
                        </div>
                        <h5>Online Voting System</h5>
                        <p>Secure digital voting platform for SSG elections and referendums.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card suggested-feature-card h-100 text-center p-4">
                        <div class="suggested-feature-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <h5>Event Management</h5>
                        <p>Comprehensive event planning and management tools for campus activities.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card suggested-feature-card h-100 text-center p-4">
                        <div class="suggested-feature-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <h5>Advanced Analytics</h5>
                        <p>Detailed insights and reports on student engagement and platform usage.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card suggested-feature-card h-100 text-center p-4">
                        <div class="suggested-feature-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h5>Push Notifications</h5>
                        <p>Real-time alerts for important announcements and updates.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6 mb-4 fade-in">
                    <div class="card suggested-feature-card h-100 text-center p-4">
                        <div class="suggested-feature-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h5>Committee Management</h5>
                        <p>Specialized tools for managing SSG committees and their activities.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <span class="bg-orb orb-1"></span>
        <span class="bg-orb orb-2"></span>
        <span class="bg-orb orb-3"></span>
        <div class="container position-relative">
            <div class="row mb-4">
                <div class="col-12 text-center fade-in appear">
                    <h2 class="display-6 fw-bold mb-2">Why students use the SSG Portal</h2>
                    <p class="text-muted mb-0">Fast processing, transparent reviews, and real-time updates</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-6 col-lg-3 fade-in appear">
                    <div class="stat-card text-center">
                        <div class="stat-icon mb-2"><i class="fas fa-users"></i></div>
                        <div class="stat-number" data-count="4500">0</div>
                        <div class="text-muted">Active Students</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 fade-in appear">
                    <div class="stat-card text-center">
                        <div class="stat-icon mb-2"><i class="fas fa-file-alt"></i></div>
                        <div class="stat-number" data-count="1200">0</div>
                        <div class="text-muted">Documents Processed</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 fade-in appear">
                    <div class="stat-card text-center">
                        <div class="stat-icon mb-2"><i class="fas fa-stopwatch"></i></div>
                        <div class="stat-number" data-count="95">0</div>
                        <div class="text-muted">% On-time Reviews</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 fade-in appear">
                    <div class="stat-card text-center">
                        <div class="stat-icon mb-2"><i class="fas fa-thumbs-up"></i></div>
                        <div class="stat-number" data-count="4.8">0</div>
                        <div class="text-muted">User Rating</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Objectives Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12 text-center fade-in appear">
                    <h2 class="display-6 fw-bold">Project Objectives</h2>
                    <p class="text-muted">Aligned with the goals of OMSC SSG</p>
                </div>
            </div>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <ul class="list-group list-group-flush shadow-sm">
                        <li class="list-group-item py-3"><i class="fas fa-sync-alt text-primary me-2"></i> To streamline updates for SSG and Students at OMSC</li>
                        <li class="list-group-item py-3"><i class="fas fa-file-export text-success me-2"></i> To digitalize reports</li>
                        <li class="list-group-item py-3"><i class="fas fa-comments text-info me-2"></i> To provide forum for student leaders</li>
                        <li class="list-group-item py-3"><i class="fas fa-chart-bar text-warning me-2"></i> To generate reports</li>
                        <li class="list-group-item py-3"><i class="fas fa-plug text-danger me-2"></i> To integrate API for user authentication</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Objectives Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12 text-center fade-in appear">
                    <h2 class="display-6 fw-bold mb-2">Project Objectives</h2>
                    <p class="text-muted mb-0">What this platform is designed to achieve</p>
                </div>
            </div>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <ol class="list-group list-group-numbered shadow-sm">
                        <li class="list-group-item">To streamline updates for SSG and Students at OMSC</li>
                        <li class="list-group-item">To digitalize reports</li>
                        <li class="list-group-item">To provide forum for student leaders</li>
                        <li class="list-group-item">To generate reports</li>
                        <li class="list-group-item">To integrate API for user authentication</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <p class="mb-0">&copy; 2025 Occidental Mindoro State College - Supreme Student Government. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/campus_animation.js"></script>
    <script>
        // Fade in animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const fadeElements = document.querySelectorAll('.fade-in');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('appear');
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -100px 0px'
            });
            
            fadeElements.forEach(element => {
                observer.observe(element);
            });
            
            // Initial fade in for hero section
            setTimeout(() => {
                document.querySelector('.hero-section .fade-in').classList.add('appear');
            }, 300);

            // Count-up animation for stats
            const counters = document.querySelectorAll('.stat-number');
            const format = (n) => {
                const num = Number(n);
                return (num % 1 !== 0) ? num.toFixed(1) : num.toLocaleString();
            };
            const runCount = (el) => {
                const target = parseFloat(el.getAttribute('data-count')) || 0;
                const duration = 1400; // ms
                const start = performance.now();
                const step = (now) => {
                    const p = Math.min(1, (now - start) / duration);
                    const val = target * (0.1 + 0.9 * p);
                    el.textContent = format(val);
                    if (p < 1) requestAnimationFrame(step); else el.textContent = format(target);
                };
                requestAnimationFrame(step);
            };
            const statsObserver = new IntersectionObserver((entries) => {
                entries.forEach(e => {
                    if (e.isIntersecting) {
                        e.target.dataset.counted || (runCount(e.target), e.target.dataset.counted = '1');
                    }
                });
            }, { threshold: 0.6 });
            counters.forEach(c => statsObserver.observe(c));
            
            // Mindoro Map Interactivity
            const campusMarkers = document.querySelectorAll('.campus-marker');
            const campusInfo = document.getElementById('campusInfo');
            const campusName = document.getElementById('campusName');
            const campusDetails = document.getElementById('campusDetails');
            const closeInfo = document.getElementById('closeInfo');
            
            // Campus information data with accurate locations
            const campusData = {
                mamburao: {
                    name: 'Mamburao Campus',
                    description: 'Main campus located in the heart of Mamburao, the capital town of Occidental Mindoro.',
                    location: 'Mamburao, Occidental Mindoro (Capital)',
                    programs: 'Bachelor of Science in Computer Science, Bachelor of Elementary Education, etc.'
                },
                sablayan: {
                    name: 'Sablayan Campus',
                    description: 'Located in the coastal town of Sablayan, known for its beautiful beaches and fishing industry.',
                    location: 'Sablayan, Occidental Mindoro',
                    programs: 'Bachelor of Science in Fisheries, Bachelor of Science in Agriculture, etc.'
                },
                sanjose: {
                    name: 'San Jose Campus',
                    description: 'Situated in San Jose, the former capital of Occidental Mindoro with rich historical significance.',
                    location: 'San Jose, Occidental Mindoro (Former Capital)',
                    programs: 'Bachelor of Science in Business Administration, Bachelor of Secondary Education, etc.'
                },
                murtha: {
                    name: 'Murtha Campus',
                    description: 'Located in the barangay of Murtha, providing education to the local community.',
                    location: 'Murtha, Occidental Mindoro',
                    programs: 'Associate in Computer Technology, etc.'
                },
                labangan: {
                    name: 'Labangan Campus',
                    description: 'Serving the agricultural community of Labangan with technical and vocational programs.',
                    location: 'Labangan, Occidental Mindoro',
                    programs: 'Bachelor of Science in Agriculture, etc.'
                },
                lubang: {
                    name: 'Lubang Campus',
                    description: 'Island campus serving the community of Lubang with maritime and fisheries programs.',
                    location: 'Lubang, Occidental Mindoro (Island Campus)',
                    programs: 'Bachelor of Science in Fisheries, Maritime Programs, etc.'
                }
            };
            
            // Add click event to each campus marker
            campusMarkers.forEach(marker => {
                marker.addEventListener('click', function() {
                    const campusId = this.getAttribute('data-campus');
                    const campus = campusData[campusId];
                    
                    if (campus) {
                        campusName.textContent = campus.name;
                        campusDetails.innerHTML = `
                            <p>${campus.description}</p>
                            <div class="mt-3">
                                <strong>Location:</strong> ${campus.location}<br>
                                <strong>Programs:</strong> ${campus.programs}
                            </div>
                            <div class="mt-3">
                                <a href="register.php" class="btn btn-primary btn-sm">Register for this Campus</a>
                                <a href="#" class="btn btn-outline-primary btn-sm ms-2">Learn More</a>
                            </div>
                        `;
                        campusInfo.classList.add('visible');
                    }
                });
            });
            
            // Close info panel
            if (closeInfo) {
                closeInfo.addEventListener('click', function() {
                    campusInfo.classList.remove('visible');
                });
            }
            
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Map initialization is handled by the Leaflet.js implementation in the head section
        });
    </script>
</body>
</html>