<?php
require_once 'includes/config.php';
?>

<?php
$page_title = 'Book Bus Tickets Online';
require_once 'includes/header.php';

// Fetch unique cities for dropdowns
$cities_result = $conn->query("SELECT DISTINCT origin as city FROM routes UNION SELECT DISTINCT destination FROM routes ORDER BY city");
$cities = [];
while ($row = $cities_result->fetch_assoc()) {
    $cities[] = $row['city'];
}
?>

<!-- HERO SECTION -->
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 hero-content">
        <h1 class="hero-title">
          Book Your<br>
          Bus Tickets<br>
          <span class="highlight">Instantly Online</span>
        </h1>
        <p class="hero-subtitle">
          Travel across India with ease. Choose across various routes, AC/Non-AC options, and seat options — all at the best prices.
        </p>
      </div>

      <div class="col-lg-6">
        <!-- SEARCH BOX -->
        <div class="search-box animate-fadeInUp">
          <div class="search-box-title">Find Your Bus</div>
          <form action="search.php" method="GET">
            <div class="row g-3">
              <div class="col-md-5">
                <label class="form-label"><i class="fas fa-map-marker-alt me-1" style="color: var(--primary);"></i> From</label>
                <select name="from" id="from" class="form-select" required>
                  <option value="" disabled selected>Select Origin</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= $city ?>"><?= $city ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-2 d-flex align-items-end justify-content-center">
                <button type="button" id="swap-cities" style="
                  width: 40px; height: 40px; border-radius: 50%; border: 1.5px solid var(--border);
                  background: var(--bg-card2); color: var(--primary); cursor: pointer;
                  display: flex; align-items: center; justify-content: center; font-size: 1rem;
                  transition: all 0.3s; margin-bottom: 2px;
                " title="Swap cities">
                  <i class="fas fa-exchange-alt"></i>
                </button>
              </div>

              <div class="col-md-5">
                <label class="form-label"><i class="fas fa-map-marker me-1" style="color: var(--accent);"></i> To</label>
                <select name="to" id="to" class="form-select" required>
                  <option value="" disabled selected>Select Destination</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= $city ?>"><?= $city ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label"><i class="fas fa-calendar-alt me-1" style="color: var(--success);"></i> Journey Date</label>
                <input type="date" name="date" id="journey-date" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label class="form-label"><i class="fas fa-users me-1" style="color: var(--warning);"></i> Passengers</label>
                <select name="passengers" class="form-select">
                  <?php for ($i = 1; $i <= 6; $i++): ?>
                    <option value="<?= $i ?>"><?= $i ?></option>
                  <?php endfor; ?>
                </select>
              </div>

              <div class="col-12">
                <button type="submit" class="btn-primary-custom w-100 justify-content-center" style="padding: 0.9rem;">
                  <i class="fas fa-search"></i> Search Available Buses
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>