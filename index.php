<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ZA - Hospital Appointment</title>
<style>
  *{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',Arial,sans-serif;}
  body{background:#F8FAFC;color:#1E293B;}
  a{text-decoration:none;color:inherit;}
  
  /* HEADER */
  header{background:#fff;box-shadow:0 2px 10px rgba(0,0,0,0.05);position:sticky;top:0;z-index:10;}
  .nav{max-width:1200px;margin:auto;display:flex;justify-content:space-between;align-items:center;padding:18px 5%;}
  .logo{font-size:24px;font-weight:800;color:#2563EB;}
  .nav-links{display:flex;gap:24px;font-weight:500;}
  .nav-btns{display:flex;gap:12px;}
  .btn{padding:10px 20px;border-radius:8px;font-weight:600;cursor:pointer;border:none;}
  .btn-outline{border:1px solid #2563EB;color:#2563EB;background:#fff;}
  .btn-primary{background:#2563EB;color:#fff;}
  .btn-primary:hover{background:#1D4ED8;}

  /* CENTER CONTAINER */
  .container{max-width:1200px;margin:40px auto;padding:0 5%;}
  .section-title{text-align:center;font-size:32px;font-weight:700;margin-bottom:12px;}
  .section-sub{text-align:center;color:#64748B;margin-bottom:40px;}

  /* HERO + SIDE BY SIDE IMAGE */
  .hero{display:grid;grid-template-columns:1fr 1fr;gap:50px;align-items:center;margin-bottom:60px;}
  .hero h1{font-size:44px;line-height:1.2;margin-bottom:16px;}
  .hero-img-container{display:flex;justify-content:center;align-items:center;width:100%;max-height:400px;overflow:hidden;}
  .hero-img-container img{width:100%;height:100%;max-width:500px;object-fit:contain;border-radius:12px;}
  .auth-card{background:#fff;padding:30px;border-radius:16px;box-shadow:0 8px 30px rgba(0,0,0,0.08);}
  .auth-card input{width:100%;padding:12px;border:1px solid #CBD5E1;border-radius:8px;margin-bottom:14px;}
  .tabs{display:flex;gap:10px;margin-bottom:20px;}
  .tab{flex:1;text-align:center;padding:10px;border-radius:8px;cursor:pointer;background:#F1F5F9;}
  .tab.active{background:#2563EB;color:#fff;}

  /* WHY CHOOSE US */
  .features{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:60px;}
  .feature-card{background:#fff;padding:24px;border-radius:12px;text-align:center;box-shadow:0 4px 12px rgba(0,0,0,0.05);}
  .feature-card .icon{font-size:32px;margin-bottom:10px;}

  /* DOCTOR CARDS */
  .doctors{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-bottom:60px;}
  .doctor-card{background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,0.06);text-align:center;}
  .doctor-card img{width:100%;height:200px;object-fit:cover;}
  .doctor-card .info{padding:16px;}
  .doctor-card .name{font-weight:700;font-size:18px;}
  .doctor-card .spec{color:#64748B;font-size:14px;margin:4px 0;}
  .doctor-card .btn{width:90%;margin-top:10px;}

  /* LOCATION */
  .location{background:#fff;padding:30px;border-radius:16px;display:flex;gap:30px;align-items:center;margin-bottom:60px;}
  .location iframe{border-radius:12px;width:100%;height:250px;border:0;}

  /* FOOTER */
  footer{background:#0F172A;color:#CBD5E1;padding:40px 5%;margin-top:60px;}
  .footer-grid{max-width:1200px;margin:auto;display:grid;grid-template-columns:repeat(4,1fr);gap:30px;}
  .footer-grid h4{color:#fff;margin-bottom:12px;}

  @media(max-width:900px){
    .hero{grid-template-columns:1fr;gap:30px;text-align:center;}
    .hero-img-container{max-height:300px;}
    .features,.doctors,.footer-grid{grid-template-columns:repeat(2,1fr);}
  }
  @media(max-width:600px){
    .features,.doctors,.footer-grid{grid-template-columns:1fr;}
  }
</style>
</head>
<body>

<!-- HEADER -->
<header>
  <div class="nav">
    <div class="logo">ZA Hospital</div>
    <div class="nav-links">
      <a href="#">Home</a>
      <a href="#doctors">Doctors</a>
      <a href="#contact">Contact</a>
    </div>
    <div class="nav-btns">
      <button class="btn btn-outline"  onclick=signin()>Sign In</button>
      <button class="btn btn-primary" onclick=signup()>Sign Up</button>
    </div>
  </div>
</header>

<!-- CENTER CONTENT -->
<main class="container">

  <!-- HERO + SIDE BY SIDE IMAGE -->
  <section class="hero">
    <div>
      <h1>Book Your Doctor Appointment Online</h1>
      <p style="color:#64748B;font-size:18px;margin-bottom:20px;">Trusted by 10,000+ patients. Get consultation in 60 seconds. No waiting lines.</p>
      <button class="btn btn-primary" onclick=signin()>Book Appointment Now</button>
    </div>
    <div class="hero-img-container">
      <img src="../ZA Hospital/includes/hospital.png" alt="Hospital Image">
    </div>
  </section>

  <!-- WHY CHOOSE US -->
  <h2 class="section-title">Why Choose Us</h2>
  <p class="section-sub">Healthcare made simple, fast and reliable</p>
  <div class="features">
    <div class="feature-card">
      <div class="icon">⚡</div>
      <h4>Instant Booking</h4>
      <p>Book in under 60 seconds</p>
    </div>
    <div class="feature-card">
      <div class="icon">👨‍⚕️</div>
      <h4>Verified Doctors</h4>
      <p>Certified specialists only</p>
    </div>
    <div class="feature-card">
      <div class="icon">🔒</div>
      <h4>Secure & Private</h4>
      <p>Your data is 100% safe</p>
    </div>
    <div class="feature-card">
      <div class="icon">🕒</div>
      <h4>24/7 Support</h4>
      <p>We’re here for you always</p>
    </div>
  </div>

  <!-- SAMPLE DOCTOR CARDS -->
  <h2 class="section-title" id="doctors">Our Top Doctors</h2>
  <p class="section-sub">Book with the best specialists in the city</p>
  <div class="doctors">
    <div class="doctor-card">
      <img src="https://via.placeholder.com/300x200" alt="doctor">
      <div class="info">
        <div class="name">Dr. Priya Sharma</div>
        <div class="spec">Cardiologist | 12 Years Exp</div>
        <div>⭐ 4.9 (320 Reviews)</div>
        
    </div>
    </div>
    <div class="doctor-card">
      <img src="https://via.placeholder.com/300x200" alt="doctor">
      <div class="info">
        <div class="name">Dr. Arjun Mehta</div>
        <div class="spec">Dermatologist | 8 Years Exp</div>
        <div>⭐ 4.8 (210 Reviews)</div>
        
      </div>
    </div>
    <div class="doctor-card">
      <img src="https://via.placeholder.com/300x200" alt="doctor">
      <div class="info">
        <div class="name">Dr. Kavya Reddy</div>
        <div class="spec">Pediatrician | 10 Years Exp</div>
        <div>⭐ 4.9 (450 Reviews)</div>
        
      </div>
    </div>
    <div class="doctor-card">
      <img src="https://via.placeholder.com/300x200" alt="doctor">
      <div class="info">
        <div class="name">Dr. Rahul Singh</div>
        <div class="spec">Orthopedic | 15 Years Exp</div>
        <div>⭐ 4.7 (180 Reviews)</div>
        
      </div>
    </div>
  </div>

  <!-- LOCATION -->
  <h2 class="section-title">Our Location</h2>
  <div class="location">
    <div style="flex:1;">
      <h3>City Hospital - Main Branch</h3>
      <p style="margin:10px 0;color:#64748B;">123, Galle Road, Colombo 03, Sri Lanka</p>
      <p><b>Phone:</b> +94 11 234 5678</p>
      <p><b>Hours:</b> Mon - Sun, 8:00 AM - 9:00 PM</p>
    </div>
    <div style="flex:1;">
      <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3960.798!2d79.8612!3d6.9271!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNsKwNTUnMzcuNiJOIDc5wrA1MSc0MC4zIkU!5e0!3m2!1sen!2slk!4v123"></iframe>
    </div>
  </div>

</main>

<!-- FOOTER -->
<?php include 'includes/footer.php'?>


<script>
    function signin(){
        window.location.href = 'login.php';
    }

    function signup(){
        window.location.href = 'reg.php'
    }
</script>
</body>
</html>