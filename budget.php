<?php
error_reporting(0);
ini_set('display_errors', 0);

include("includes/auth.php");
include("config/db.php");
$uid = $_SESSION['user_id'];

$userStmt = $conn->prepare("SELECT name, email, profile_pic FROM users WHERE id=?");
$userStmt->bind_param("i", $uid);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

// Ensure table exists
$conn->query("CREATE TABLE IF NOT EXISTS transactions (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    type       ENUM('income','expense') NOT NULL,
    category   VARCHAR(100) NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    note       VARCHAR(255) DEFAULT '',
    tx_date    DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Migration: add tx_date if missing
$col = $conn->query("SHOW COLUMNS FROM transactions LIKE 'tx_date'");
if ($col && $col->num_rows === 0) {
    $conn->query("ALTER TABLE transactions ADD COLUMN tx_date DATE NOT NULL DEFAULT (CURRENT_DATE)");
    $conn->query("UPDATE transactions SET tx_date = DATE(created_at) WHERE tx_date IS NULL");
}

$msg     = '';
$msgType = 'success';
$editTx  = null;

// DELETE
if (isset($_GET['delete'])) {
    $d = $conn->prepare("DELETE FROM transactions WHERE id=? AND user_id=?");
    $d->bind_param("ii", (int)$_GET['delete'], $uid);
    $d->execute();
    $redirectMonth = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
    header("Location: budget.php?month=$redirectMonth&msg=" . urlencode('🗑️ Entry deleted.'));
    exit();
}

// LOAD EDIT
if (isset($_GET['edit'])) {
    $e = $conn->prepare("SELECT * FROM transactions WHERE id=? AND user_id=?");
    $e->bind_param("ii", (int)$_GET['edit'], $uid);
    $e->execute();
    $editTx = $e->get_result()->fetch_assoc();
}

// ADD / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type     = in_array($_POST['type'] ?? '', ['income','expense']) ? $_POST['type'] : 'expense';
    $category = trim($_POST['category'] ?? '');
    $amount   = floatval($_POST['amount'] ?? 0);
    $note     = trim($_POST['note'] ?? '');
    $tx_date  = !empty($_POST['tx_date']) ? $_POST['tx_date'] : date('Y-m-d');
    $edit_id  = (int)($_POST['edit_id'] ?? 0);

    if ($amount <= 0) {
        $msg = '❌ Amount must be greater than 0.';
        $msgType = 'error';
    } elseif (!$category) {
        $msg = '❌ Please select a category.';
        $msgType = 'error';
    } else {
        if ($edit_id > 0) {
            $s = $conn->prepare("UPDATE transactions SET type=?, category=?, amount=?, note=?, tx_date=? WHERE id=? AND user_id=?");
            $s->bind_param("ssdssii", $type, $category, $amount, $note, $tx_date, $edit_id, $uid);
            $s->execute();
            $successMsg = '✅ Entry updated!';
        } else {
            $s = $conn->prepare("INSERT INTO transactions (user_id, type, category, amount, note, tx_date) VALUES (?,?,?,?,?,?)");
            $s->bind_param("issdss", $uid, $type, $category, $amount, $note, $tx_date);
            $s->execute();
            $successMsg = '✅ Entry added!';
        }
        $redirectMonth = substr($tx_date, 0, 7);
        header("Location: budget.php?month=$redirectMonth&msg=" . urlencode($successMsg));
        exit();
    }
}

if (isset($_GET['msg'])) $msg = urldecode($_GET['msg']);

// Month filter
$selectedMonth = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');

// ── Monthly summary (for selected month) ──────────────────────────────
$sumQ = $conn->prepare(
    "SELECT type, COALESCE(SUM(amount),0) AS total 
     FROM transactions 
     WHERE user_id=? AND DATE_FORMAT(tx_date,'%Y-%m')=? 
     GROUP BY type"
);
$sumQ->bind_param("is", $uid, $selectedMonth);
$sumQ->execute();
$totalIncome  = 0.0;
$totalExpense = 0.0;
$sumRes = $sumQ->get_result();
while ($r = $sumRes->fetch_assoc()) {
    if ($r['type'] === 'income') $totalIncome  = (float)$r['total'];
    else                         $totalExpense = (float)$r['total'];
}
$netSavings = $totalIncome - $totalExpense;

// ── Yearly chart — 2026, 12 months ────────────────────────────────────
$chartYear   = 2026;
$monthNames  = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$yearlyChart = [];
for ($m = 1; $m <= 12; $m++) {
    $yearlyChart[$m] = ['label' => $monthNames[$m-1], 'income' => 0.0, 'expense' => 0.0];
}
$yQ = $conn->prepare(
    "SELECT MONTH(tx_date) AS mo, type, COALESCE(SUM(amount),0) AS total
     FROM transactions
     WHERE user_id=? AND YEAR(tx_date)=?
     GROUP BY MONTH(tx_date), type"
);
$yQ->bind_param("ii", $uid, $chartYear);
$yQ->execute();
$yRes = $yQ->get_result();
while ($r = $yRes->fetch_assoc()) {
    $yearlyChart[(int)$r['mo']][$r['type']] = (float)$r['total'];
}
$chartMax = 1;
foreach ($yearlyChart as $m) $chartMax = max($chartMax, $m['income'], $m['expense']);

// ── All transactions (newest first) ────────────────────────────────────
$txQ = $conn->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY tx_date DESC, id DESC");
$txQ->bind_param("i", $uid);
$txQ->execute();
$txList = $txQ->get_result()->fetch_all(MYSQLI_ASSOC);

// ── Month options ───────────────────────────────────────────────────────
$monthOptions = [];
for ($i = 0; $i < 24; $i++) $monthOptions[] = date('Y-m', strtotime("-$i months"));

$expCats  = ['Food','Transport','Shopping','Education','Entertainment','Health','Other'];
$incCats  = ['Allowance','Part-time','Gift','Other'];
$chartTitle = date('F Y', mktime(0,0,0,(int)substr($selectedMonth,5,2),1,(int)substr($selectedMonth,0,4)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Budget — LUMINAE</title>
<link rel="stylesheet" href="assets/style.css">
<style>
/* summary cards */
.bud-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem}
.bud-card{background:linear-gradient(135deg,#fff,#fdf6e8);border:1.5px solid #f5e6c0;border-radius:20px;padding:1.3rem 1rem;text-align:center;box-shadow:0 6px 20px rgba(196,146,42,.08)}
.bud-card .bc-icon{font-size:1.6rem;margin-bottom:.3rem}
.bud-card .bc-label{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#a07030;margin-bottom:.4rem}
.bud-card .bc-amount{font-size:1.45rem;font-weight:800}
.bc-income  .bc-amount{color:#2a7a40}
.bc-expense .bc-amount{color:#a05030}
.bc-net     .bc-amount{color:<?php echo $netSavings>=0?'#2a7a40':'#a05030'; ?>}
.bc-sub{font-size:.72rem;color:#a07030;margin-top:.3rem}

/* month selector */
.month-row{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
.month-row select{padding:.55rem 1rem;border-radius:14px;border:2px solid #f5e6c0;background:#fdf6e8;color:#7a4810;font-weight:700;cursor:pointer}
.month-row select:focus{border-color:#c4922a;outline:none}
.month-row button{padding:.55rem 1.1rem;border-radius:14px;background:linear-gradient(135deg,#c4922a,#d4a843);color:#fff;border:none;font-weight:700;cursor:pointer}

/* yearly bar chart */
.chart-wrap{overflow-x:auto;padding-bottom:.5rem}
.chart-bars{display:flex;align-items:flex-end;gap:6px;height:160px;padding:0 .5rem}
.chart-col{display:flex;flex-direction:column;align-items:center;flex:1;min-width:30px}
.chart-pair{display:flex;gap:3px;align-items:flex-end;height:130px;width:100%}
.bar{flex:1;border-radius:5px 5px 0 0;min-height:3px;cursor:pointer;transition:opacity .15s}
.bar:hover{opacity:.72}
.bar-in{background:linear-gradient(180deg,#d4a843,#b8811e)}
.bar-ex{background:linear-gradient(180deg,#c47a5a,#a05030)}
.chart-lbl{font-size:.6rem;color:#a07030;font-weight:700;margin-top:4px;white-space:nowrap}
.chart-legend{display:flex;gap:1rem;justify-content:center;margin-top:.7rem}
.leg-dot{width:9px;height:9px;border-radius:50%;display:inline-block;margin-right:3px;vertical-align:middle}
.leg-dot.in{background:#c4922a}.leg-dot.ex{background:#a05030}
.chart-legend span{font-size:.76rem;color:#a07030;font-weight:600}
.chart-year-label{font-size:.82rem;color:#c4922a;font-weight:700;text-align:center;margin-bottom:.5rem}

/* type toggle */
.type-tog{display:flex;gap:.5rem;margin-bottom:1rem}
.type-tog input{display:none}
.type-tog label{flex:1;text-align:center;padding:.65rem;border-radius:14px;border:2px solid #f5e6c0;background:#fdf6e8;cursor:pointer;font-weight:700;color:#a07030;transition:all .2s}
.type-tog input:checked+label{background:linear-gradient(135deg,#d4a843,#c4922a);color:#fff;border-color:#c4922a}

/* form */
.bud-btn{width:100%;padding:13px;border:none;border-radius:14px;background:linear-gradient(135deg,#d4a843,#c4922a);color:#fff;font-weight:700;font-size:.95rem;cursor:pointer;margin-top:.5rem;box-shadow:0 6px 20px rgba(196,146,42,.2);transition:transform .15s}
.bud-btn:hover{transform:translateY(-2px)}
.edit-note{background:#fdf6e8;border:1.5px solid #d4a843;border-radius:12px;padding:.6rem 1rem;font-size:.85rem;color:#7a5010;margin-bottom:1rem}

/* table */
.tx-tbl{width:100%;border-collapse:collapse}
.tx-tbl th{text-align:left;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#a07030;padding:.5rem .7rem;border-bottom:2px solid #f5e6c0}
.tx-tbl td{padding:.6rem .7rem;border-bottom:1px solid #fdf0d0;font-size:.84rem;color:#5a3010}
.tx-tbl tr:last-child td{border-bottom:none}
.tx-tbl tr:hover td{background:#fdf6e8}
.badge{padding:.2rem .65rem;border-radius:20px;font-size:.7rem;font-weight:700}
.badge.income{background:#e8f7ec;color:#2a7a40}
.badge.expense{background:#f7e8e0;color:#a05030}
.act a{padding:.2rem .6rem;border-radius:9px;font-size:.72rem;font-weight:700;margin-right:3px;text-decoration:none;display:inline-block}
.act .ed{background:#fdf0d0;color:#a07030}.act .ed:hover{background:#f5e6c0}
.act .dl{background:#f7e8e0;color:#a05030}.act .dl:hover{background:#efd8cc}

.section-card{border-color:#f5e6c0}
@media(max-width:600px){.bud-grid{grid-template-columns:1fr}.tx-tbl{font-size:.76rem}.chart-lbl{font-size:.5rem}}
</style>
</head>
<body>

<header>
  <div class="nav-container">
    <div class="logo-wrap">
      <a href="dashboard.php" class="logo">LUMINAE</a>
      <span class="logo-tagline">where little moments glow ✨</span>
    </div>
    <nav class="nav-links"><a href="logout.php" class="logout-btn">Logout 👋</a></nav>
  </div>
</header>

<main class="dashboard-layout">
  <aside class="sidebar">
    <div class="sidebar-profile">
      <?php if (!empty($user['profile_pic'])): ?>
        <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile" class="avatar-circle">
      <?php else: ?>
        <div class="avatar-circle"><?php echo strtoupper(substr($user['name']??'U',0,1)); ?></div>
      <?php endif; ?>
      <div class="sidebar-profile-info">
        <p class="profile-name"><?php echo htmlspecialchars($user['name']??'Friend'); ?></p>
        <span class="profile-note">Budget 💰</span>
      </div>
    </div>
    <ul class="nav-menu">
      <li><a href="dashboard.php">Home</a></li>
      <li><a href="moments.php">Moments</a></li>
      <li><a href="special.php">Special People</a></li>
      <li><a href="mood.php">Mood Calendar</a></li>
      <li><a href="memory_capsule.php">My Gallery 🖼️</a></li>
      <li><a href="budget.php" class="active">Budget 💰</a></li>
      <li><a href="settings.php">Settings</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </aside>

  <section class="dashboard-main">

    <!-- hero + month picker -->
    <section class="hero-card" style="background:linear-gradient(135deg,#fdf6e8,#f5e6c0);border-color:#d4a843;margin-bottom:1.5rem">
      <div class="hero-header">
        <div>
          <p class="eyebrow" style="color:#c4922a">Personal Budget</p>
          <h1 style="color:#5a3010">🌟 Your Money Journal</h1>
          <p class="hero-copy" style="color:#8a5820">Add income &amp; expenses — totals update automatically by month.</p>
        </div>
        <form method="GET" class="month-row">
          <select name="month">
            <?php foreach ($monthOptions as $mo): ?>
              <option value="<?php echo $mo ?>" <?php echo $mo===$selectedMonth?'selected':''; ?>>
                <?php echo date('F Y', strtotime($mo.'-01')); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit">View ✨</button>
        </form>
      </div>
    </section>

    <!-- message -->
    <?php if ($msg): ?>
      <div class="message <?php echo $msgType; ?>" style="margin-bottom:1rem"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <!-- summary cards — auto-calculated from selected month -->
    <div class="bud-grid">
      <div class="bud-card bc-income">
        <div class="bc-icon">💰</div>
        <div class="bc-label">Total Income</div>
        <div class="bc-amount">৳<?php echo number_format($totalIncome,2); ?></div>
        <div class="bc-sub"><?php echo $chartTitle; ?></div>
      </div>
      <div class="bud-card bc-expense">
        <div class="bc-icon">💸</div>
        <div class="bc-label">Total Expense</div>
        <div class="bc-amount">৳<?php echo number_format($totalExpense,2); ?></div>
        <div class="bc-sub"><?php echo $chartTitle; ?></div>
      </div>
      <div class="bud-card bc-net">
        <div class="bc-icon"><?php echo $netSavings>=0?'✨':'😮'; ?></div>
        <div class="bc-label">Net Savings</div>
        <div class="bc-amount">
          <?php echo ($netSavings<0?'-':'').'৳'.number_format(abs($netSavings),2); ?>
          <?php echo $netSavings<0?' <small style="font-size:.6em">(deficit)</small>':''; ?>
        </div>
        <div class="bc-sub"><?php echo $chartTitle; ?></div>
      </div>
    </div>

    <!-- 2026 yearly chart -->
    <section class="section-card" style="margin-bottom:1.5rem">
      <div class="section-header">
        <div>
          <p class="eyebrow">Yearly Overview</p>
          <h2>2026 — Income vs Expense</h2>
        </div>
      </div>
      <div class="chart-year-label">📅 All 12 months of 2026</div>
      <div class="chart-wrap">
        <div class="chart-bars">
          <?php foreach ($yearlyChart as $mn => $d):
            $iH = $chartMax > 0 ? ($d['income']  / $chartMax) * 120 : 0;
            $eH = $chartMax > 0 ? ($d['expense'] / $chartMax) * 120 : 0;
          ?>
          <div class="chart-col">
            <div class="chart-pair">
              <div class="bar bar-in" style="height:<?php echo max(3,$iH); ?>px"
                   title="<?php echo $d['label']; ?> Income: ৳<?php echo number_format($d['income'],2); ?>"></div>
              <div class="bar bar-ex" style="height:<?php echo max(3,$eH); ?>px"
                   title="<?php echo $d['label']; ?> Expense: ৳<?php echo number_format($d['expense'],2); ?>"></div>
            </div>
            <div class="chart-lbl"><?php echo $d['label']; ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="chart-legend">
        <span><span class="leg-dot in"></span>Income</span>
        <span><span class="leg-dot ex"></span>Expense</span>
      </div>
    </section>

    <!-- add / edit form -->
    <section class="section-card" style="margin-bottom:1.5rem">
      <div class="section-header">
        <div>
          <p class="eyebrow"><?php echo $editTx?'Edit Entry':'New Entry'; ?></p>
          <h2><?php echo $editTx?'Update record ✏️':'Add income or expense 🌟'; ?></h2>
        </div>
      </div>

      <?php if ($editTx): ?>
        <div class="edit-note">✏️ Editing entry — <a href="budget.php?month=<?php echo $selectedMonth; ?>">Cancel</a></div>
      <?php endif; ?>

      <form method="POST" action="budget.php">
        <?php if ($editTx): ?>
          <input type="hidden" name="edit_id" value="<?php echo $editTx['id']; ?>">
        <?php endif; ?>

        <div class="type-tog">
          <input type="radio" name="type" id="ty-ex" value="expense"
            <?php echo (!$editTx || $editTx['type']==='expense')?'checked':''; ?>>
          <label for="ty-ex">💸 Expense</label>
          <input type="radio" name="type" id="ty-in" value="income"
            <?php echo ($editTx && $editTx['type']==='income')?'checked':''; ?>>
          <label for="ty-in">💰 Income</label>
        </div>

        <label>Category</label>
        <select name="category" id="catSel" required>
          <option value="">— choose —</option>
          <optgroup label="Expense" id="grpEx">
            <?php foreach ($expCats as $c): ?>
              <option value="<?php echo $c ?>" <?php echo ($editTx&&$editTx['category']===$c)?'selected':''; ?>><?php echo $c; ?></option>
            <?php endforeach; ?>
          </optgroup>
          <optgroup label="Income" id="grpIn">
            <?php foreach ($incCats as $c): ?>
              <option value="<?php echo $c ?>" <?php echo ($editTx&&$editTx['category']===$c)?'selected':''; ?>><?php echo $c; ?></option>
            <?php endforeach; ?>
          </optgroup>
        </select>

        <label>Amount (৳)</label>
        <input type="number" name="amount" step="0.01" min="0.01" placeholder="0.00" required
               value="<?php echo $editTx?(float)$editTx['amount']:''; ?>">

        <label>Note <span style="font-weight:400;color:#a07030">(optional)</span></label>
        <input type="text" name="note" placeholder="What was this for?"
               value="<?php echo $editTx?htmlspecialchars($editTx['note']):''; ?>">

        <label>Date</label>
        <input type="date" name="tx_date"
               value="<?php echo $editTx?htmlspecialchars($editTx['tx_date']):date('Y-m-d'); ?>" required>

        <button type="submit" class="bud-btn">
          <?php echo $editTx?'✨ Update Entry':'✨ Add Entry'; ?>
        </button>
      </form>
    </section>

    <!-- transactions list -->
    <section class="section-card">
      <div class="section-header">
        <div>
          <p class="eyebrow">All Transactions</p>
          <h2>Your money log 🌟</h2>
        </div>
      </div>
      <?php if (count($txList) > 0): ?>
        <div style="overflow-x:auto">
          <table class="tx-tbl">
            <thead>
              <tr>
                <th>Date</th><th>Type</th><th>Category</th><th>Note</th><th>Amount</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($txList as $tx): ?>
              <tr>
                <td><?php echo date('M d, Y', strtotime($tx['tx_date'])); ?></td>
                <td><span class="badge <?php echo $tx['type']; ?>"><?php echo ucfirst($tx['type']); ?></span></td>
                <td><?php echo htmlspecialchars($tx['category']); ?></td>
                <td><?php echo htmlspecialchars($tx['note']?:'—'); ?></td>
                <td style="font-weight:700;color:<?php echo $tx['type']==='income'?'#2a7a40':'#a05030'; ?>">
                  <?php echo ($tx['type']==='income'?'+':'-').'৳'.number_format($tx['amount'],2); ?>
                </td>
                <td class="act">
                  <a href="budget.php?edit=<?php echo $tx['id']; ?>&month=<?php echo substr($tx['tx_date'],0,7); ?>" class="ed">✏️ Edit</a>
                  <a href="budget.php?delete=<?php echo $tx['id']; ?>&month=<?php echo $selectedMonth; ?>" class="dl"
                     onclick="return confirm('Delete this entry?')">🗑️ Delete</a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state"><p>✨ No transactions yet — add your first entry above!</p></div>
      <?php endif; ?>
    </section>

  </section>
</main>

<footer>
  <p style="color:#c4922a">✨ Every coin saved is a moment of freedom ✨</p>
</footer>

<script>
function syncCats() {
  const type = document.querySelector('input[name="type"]:checked')?.value;
  const sel  = document.getElementById('catSel');
  const exG  = document.getElementById('grpEx');
  const inG  = document.getElementById('grpIn');
  if (!sel) return;
  exG.style.display = type === 'income'  ? 'none' : '';
  inG.style.display = type === 'expense' ? 'none' : '';
  const exCats = <?php echo json_encode($expCats); ?>;
  const inCats = <?php echo json_encode($incCats); ?>;
  if (type === 'income'  && exCats.includes(sel.value)) sel.value = '';
  if (type === 'expense' && inCats.includes(sel.value)) sel.value = '';
}
document.querySelectorAll('input[name="type"]').forEach(r => r.addEventListener('change', syncCats));
syncCats();
</script>
</body>
</html>
