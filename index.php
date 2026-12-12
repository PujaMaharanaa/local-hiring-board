<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Find Local Blue-Collar & Gig Jobs';
$activeNav = 'home';

// Platform counts for hero stats
$stats = ['open_jobs' => 0, 'workers' => 0, 'employers' => 0];
$r1 = $conn->query("SELECT COUNT(*) AS c FROM `jobs` WHERE status = 'open'");
if ($r1) $stats['open_jobs'] = (int)$r1->fetch_assoc()['c'];
$r2 = $conn->query("SELECT COUNT(*) AS c FROM `workers` WHERE status = 'active'");
if ($r2) $stats['workers'] = (int)$r2->fetch_assoc()['c'];
$r3 = $conn->query("SELECT COUNT(*) AS c FROM `employers` WHERE status = 'active'");
if ($r3) $stats['employers'] = (int)$r3->fetch_assoc()['c'];

// Categories with open job counts
$categories = [];
$catSql = "
    SELECT c.id, c.name, c.slug, c.icon,
           COUNT(j.id) AS job_count
    FROM `categories` c
    LEFT JOIN `jobs` j ON j.category_id = c.id AND j.status = 'open'
    GROUP BY c.id
    ORDER BY c.name ASC
";
$catRes = $conn->query($catSql);
while ($catRes && $row = $catRes->fetch_assoc()) {
    $categories[] = $row;
}

// Distinct locations for datalist suggestions
$locations = [];
$locRes = $conn->query("SELECT DISTINCT location FROM `jobs` WHERE status = 'open' ORDER BY location ASC LIMIT 30");
while ($locRes && $row = $locRes->fetch_assoc()) {
    $locations[] = $row['location'];
}

// Latest open jobs (limit 6)
$latestJobs = [];
$jobSql = "
    SELECT j.*, e.business_name
    FROM `jobs` j
    INNER JOIN `employers` e ON e.id = j.employer_id
    WHERE j.status = 'open'
    ORDER BY j.created_at DESC
    LIMIT 6
";
$jobRes = $conn->query($jobSql);
while ($jobRes && $row = $jobRes->fetch_assoc()) {
    $latestJobs[] = $row;
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-inner">
    <span class="hero-pill">Direct Local Hiring &bull; No Middlemen</span>
    <h1>Find Trusted <span>Blue-Collar</span> &amp; Gig Jobs Near You</h1>
    <p class="hero-sub">
      Connect directly with local contractors, workshops, transport teams, and businesses hiring skilled tradespeople every day.
    </p>

    <form action="<?= e(base_url('jobs.php')) ?>" method="get" class="search-bar">
      <input type="text" name="q" placeholder="Job title, skill, or trade (e.g. Electrician, Driver)">
      <input type="text" name="location" list="locationList" placeholder="Location or area">
      <datalist id="locationList">
        <?php foreach ($locations as $loc): ?>
          <option value="<?= e($loc) ?>">
        <?php endforeach; ?>
      </datalist>
      <select name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-lg">Search Jobs</button>
    </form>

    <div class="hero-stats">
      <div><strong><?= $stats['open_jobs'] ?>+</strong> Open Jobs</div>
      <div><strong><?= $stats['workers'] ?>+</strong> Skilled Workers</div>
      <div><strong><?= $stats['employers'] ?>+</strong> Local Employers</div>
    </div>
  </div>
</section>

<section class="section section-light">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Browse by Trade &amp; Category</h2>
        <p>Pick your skill category to see active local openings.</p>
      </div>
      <a href="<?= e(base_url('jobs.php')) ?>" class="btn btn-outline btn-sm">View All Categories</a>
    </div>

    <div class="category-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(base_url('jobs.php?category=' . urlencode($cat['name']))) ?>" class="category-card">
          <div class="cat-icon"><?= e($cat['icon']) ?></div>
          <h3><?= e($cat['name']) ?></h3>
          <span class="cat-count"><?= (int)$cat['job_count'] ?> open <?= (int)$cat['job_count'] === 1 ? 'job' : 'jobs' ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Latest Local Job Openings</h2>
        <p>Fresh full-time, daily wage, contract, and gig opportunities posted by local employers.</p>
      </div>
      <a href="<?= e(base_url('jobs.php')) ?>" class="btn btn-navy btn-sm">Browse All Jobs &rarr;</a>
    </div>

    <?php if (empty($latestJobs)): ?>
      <div class="panel-card">
        <p>No jobs are posted yet. <a href="<?= e(base_url('register-employer.php')) ?>">Register as an employer</a> to post the first job, or visit <a href="<?= e(base_url('setup.php')) ?>">setup.php</a> to load sample jobs.</p>
      </div>
    <?php else: ?>
      <div class="jobs-grid">
        <?php foreach ($latestJobs as $job): ?>
          <article class="job-card">
            <div>
              <div class="job-card-top">
                <div>
                  <h3 class="job-title">
                    <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>"><?= e($job['title']) ?></a>
                  </h3>
                  <div class="job-company"><?= e($job['business_name']) ?></div>
                </div>
                <span class="badge badge-orange"><?= e($job['job_type']) ?></span>
              </div>

              <div class="job-meta" style="margin: 12px 0;">
                <span>📍 <?= e($job['location']) ?></span>
                <span>🛠️ <?= e($job['category_name']) ?></span>
                <span>👥 <?= (int)$job['workers_needed'] ?> needed</span>
              </div>

              <div class="job-salary"><?= e($job['salary_range']) ?></div>

              <p class="job-excerpt" style="margin-top: 12px;">
                <?= e(mb_strimwidth(strip_tags($job['description']), 0, 120, '...')) ?>
              </p>
            </div>

            <div class="job-card-foot">
              <span class="job-time">Posted <?= e(time_ago($job['created_at'])) ?></span>
              <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>" class="btn btn-primary btn-sm">View &amp; Apply</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-light">
  <div class="container">
    <div class="cta-split">
      <div class="cta-box">
        <h3>Looking for Work or Daily Gigs?</h3>
        <p>Create your free worker profile in 2 minutes, showcase your trade skills &amp; experience, and apply directly to local employers.</p>
        <a href="<?= e(base_url('register-worker.php')) ?>" class="btn btn-primary">Register as a Worker</a>
      </div>
      <div class="cta-box navy">
        <h3>Hiring Skilled Tradespeople?</h3>
        <p>Post jobs for electricians, plumbers, drivers, helpers, and more. Review applicants, accept workers, and contact them directly.</p>
        <a href="<?= e(base_url('register-employer.php')) ?>" class="btn btn-primary">Register as an Employer</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
