<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Browse Local Jobs';
$activeNav = 'jobs';

$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$category = trim($_GET['category'] ?? '');
$jobType = trim($_GET['job_type'] ?? '');

$categories = get_all_categories($conn);
$jobTypes = ['Full-time', 'Part-time', 'Daily Wage', 'Contract', 'One-time Gig'];

$locations = [];
$locRes = $conn->query("SELECT DISTINCT location FROM `jobs` WHERE status = 'open' ORDER BY location ASC");
while ($locRes && $row = $locRes->fetch_assoc()) {
    $locations[] = $row['location'];
}

$where = ["j.status = 'open'", "e.status = 'active'"];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = "(j.title LIKE ? OR j.description LIKE ? OR j.category_name LIKE ? OR e.business_name LIKE ?)";
    $likeQ = '%' . $q . '%';
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
    $types .= 'ssss';
}

if ($location !== '') {
    $where[] = "j.location LIKE ?";
    $params[] = '%' . $location . '%';
    $types .= 's';
}

if ($category !== '') {
    $where[] = "j.category_name = ?";
    $params[] = $category;
    $types .= 's';
}

if ($jobType !== '' && in_array($jobType, $jobTypes, true)) {
    $where[] = "j.job_type = ?";
    $params[] = $jobType;
    $types .= 's';
}

$sql = "
    SELECT j.*, e.business_name, e.business_type
    FROM `jobs` j
    INNER JOIN `employers` e ON e.id = j.employer_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY j.created_at DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
$jobs = [];
while ($row = $res->fetch_assoc()) {
    $jobs[] = $row;
}
$stmt->close();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Find Local Blue-Collar &amp; Gig Jobs</h1>
    <p>Filter open positions by trade category, area/location, or work type.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form method="get" action="<?= e(base_url('jobs.php')) ?>" class="filter-panel">
      <div class="filter-grid">
        <div class="form-group" style="margin-bottom:0;">
          <label for="filterQ">Keyword or Skill</label>
          <input type="text" id="filterQ" name="q" class="form-control" value="<?= e($q) ?>" placeholder="e.g. Wiring, Driver, Helper">
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label for="filterLocation">Location</label>
          <input type="text" id="filterLocation" name="location" list="filterLocList" class="form-control" value="<?= e($location) ?>" placeholder="Any location">
          <datalist id="filterLocList">
            <?php foreach ($locations as $loc): ?>
              <option value="<?= e($loc) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label for="filterCategory">Category</label>
          <select id="filterCategory" name="category" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['name']) ?>" <?= $category === $cat['name'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label for="filterType">Job Type</label>
          <select id="filterType" name="job_type" class="form-control">
            <option value="">All Types</option>
            <?php foreach ($jobTypes as $jt): ?>
              <option value="<?= e($jt) ?>" <?= $jobType === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="btn-row">
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="<?= e(base_url('jobs.php')) ?>" class="btn btn-secondary">Reset</a>
        </div>
      </div>
    </form>

    <div class="section-head" style="margin-bottom:18px;">
      <div>
        <h2><?= count($jobs) ?> Matching <?= count($jobs) === 1 ? 'Job' : 'Jobs' ?></h2>
        <?php if ($q || $location || $category || $jobType): ?>
          <p>
            Active filters:
            <?php if ($q): ?><span class="badge badge-navy">Keyword: <?= e($q) ?></span> <?php endif; ?>
            <?php if ($location): ?><span class="badge badge-navy">Location: <?= e($location) ?></span> <?php endif; ?>
            <?php if ($category): ?><span class="badge badge-orange">Category: <?= e($category) ?></span> <?php endif; ?>
            <?php if ($jobType): ?><span class="badge badge-muted">Type: <?= e($jobType) ?></span> <?php endif; ?>
          </p>
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($jobs)): ?>
      <div class="panel-card" style="text-align:center; padding:42px;">
        <h3>No matching jobs found</h3>
        <p class="muted-note">Try clearing one or more filters or searching another nearby location.</p>
        <a href="<?= e(base_url('jobs.php')) ?>" class="btn btn-primary">Show All Open Jobs</a>
      </div>
    <?php else: ?>
      <div class="jobs-grid">
        <?php foreach ($jobs as $job): ?>
          <article class="job-card">
            <div>
              <div class="job-card-top">
                <div>
                  <h3 class="job-title">
                    <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>"><?= e($job['title']) ?></a>
                  </h3>
                  <div class="job-company"><?= e($job['business_name']) ?> &bull; <?= e($job['business_type']) ?></div>
                </div>
                <span class="badge badge-orange"><?= e($job['job_type']) ?></span>
              </div>

              <div class="job-meta" style="margin: 12px 0;">
                <span>📍 <?= e($job['location']) ?></span>
                <span>🛠️ <?= e($job['category_name']) ?></span>
                <span>🎓 <?= e($job['experience_required']) ?></span>
              </div>

              <div class="job-salary"><?= e($job['salary_range']) ?></div>

              <p class="job-excerpt" style="margin-top: 12px;">
                <?= e(mb_strimwidth(strip_tags($job['description']), 0, 125, '...')) ?>
              </p>
            </div>

            <div class="job-card-foot">
              <span class="job-time">Posted <?= e(time_ago($job['created_at'])) ?></span>
              <a href="<?= e(base_url('job-details.php?id=' . (int)$job['id'])) ?>" class="btn btn-primary btn-sm">View Details &amp; Apply</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
