<?php
function renderHead(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($title) ?> — Droguerie</title>
  <style>
    :root {
      --ink: #0a0a0a;
      --muted: #6b6b6b;
      --line: #d4d4d4;
      --soft: #f2f2f2;
      --paper: #fff;
      --bg: #e9e9e6;
      --accent: #1d4ed8;
      --danger: #c81e1e;
      --warn: #b45309;
      --ok: #15803d;
      --r: 10px;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--ink);
      font-size: 14px;
    }
    button, input, select { font: inherit; color: inherit; }
    button { cursor: pointer; }

    .topbar {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 0 20px;
      min-height: 58px;
      background: var(--paper);
      border-bottom: 2px solid var(--ink);
      flex-wrap: wrap;
    }
    .logo { display: flex; align-items: center; gap: 8px; font-weight: 700; text-decoration: none; color: var(--ink); }
    .logo b {
      width: 28px; height: 28px;
      border: 2px solid var(--ink);
      border-radius: 7px;
      display: grid; place-items: center;
      font-size: 12px;
    }
    .nav { display: flex; gap: 6px; flex: 1; flex-wrap: wrap; }
    .nav a {
      text-decoration: none;
      padding: 8px 14px;
      border-radius: 8px;
      font-weight: 500;
      color: var(--muted);
    }
    .nav a.active { background: var(--ink); color: #fff; }

    .shell { max-width: 1240px; margin: 0 auto; padding: 20px; }
    .ph {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 16px;
      flex-wrap: wrap;
    }
    .ph h1, .ph h2 { margin: 0; font-size: 22px; letter-spacing: -.02em; }
    .ph p { margin: 3px 0 0; color: var(--muted); font-size: 13px; }

    .card {
      border: 1.5px solid var(--ink);
      border-radius: var(--r);
      background: var(--paper);
    }
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      border: 1.5px solid var(--ink); background: #fff; border-radius: 8px;
      padding: 0 14px; height: 40px; font-weight: 600; white-space: nowrap;
      text-decoration: none;
    }
    .btn.primary { background: var(--ink); color: #fff; }
    .btn.accent { background: var(--accent); border-color: var(--accent); color: #fff; }
    .btn.ghost { border-color: var(--line); }
    .btn.sm { height: 32px; padding: 0 10px; font-size: 12px; }
    .btn:disabled { opacity: .35; cursor: not-allowed; }

    .field { display: flex; flex-direction: column; gap: 6px; }
    .field label { font-size: 12px; font-weight: 600; }
    .field small { color: var(--muted); font-size: 11px; }
    .inp {
      height: 42px; border: 1.5px solid var(--ink); border-radius: 8px;
      padding: 0 12px; background: #fff; width: 100%; min-width: 0;
    }
    .inp:focus, .btn:focus-visible, select:focus {
      outline: 3px solid var(--accent); outline-offset: 1px;
    }
    .mono { font-family: ui-monospace, monospace; font-size: 12px; }
    .muted { color: var(--muted); }
    .num { text-align: right; font-variant-numeric: tabular-nums; }

    .badge {
      display: inline-flex; align-items: center; gap: 5px;
      font-size: 12px; font-weight: 600;
      border: 1.5px solid currentColor; border-radius: 999px;
      padding: 2px 9px; white-space: nowrap;
    }
    .badge.ok { color: var(--ok); }
    .badge.low { color: var(--warn); }
    .badge.out { color: #fff; background: var(--danger); border-color: var(--danger); }
    .badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .badge.out::before { background: #fff; }

    table { width: 100%; border-collapse: collapse; }
    th {
      font-size: 11px; text-transform: uppercase; letter-spacing: .06em;
      color: var(--muted); text-align: left; font-weight: 600;
      padding: 10px 14px; border-bottom: 1.5px solid var(--ink); background: var(--soft);
    }
    td { padding: 10px 14px; border-bottom: 1px solid var(--line); vertical-align: middle; }
    tr:last-child td { border-bottom: 0; }
    tr.crit td { background: #fdf0f0; }

    .empty {
      padding: 36px 16px; text-align: center; color: var(--muted);
      border: 2px dashed var(--line); border-radius: var(--r); margin: 14px;
    }
    .msg-bar {
      margin: 10px 0; padding: 10px 14px; border-radius: 8px;
      background: var(--paper); border: 1.5px solid var(--ink); font-weight: 500;
    }

    /* POS & Dashboard */
    .pos { display: grid; grid-template-columns: 1fr 320px; gap: 20px; align-items: start; }
    .scan {
      display: flex; align-items: center; gap: 10px;
      border: 3px solid var(--ink); border-radius: 12px;
      padding: 0 14px; height: 60px; background: #fff; margin-bottom: 12px;
    }
    .scan:focus-within { border-color: var(--accent); box-shadow: 0 0 0 4px rgba(29,78,216,.15); }
    .scan input { border: 0; outline: 0; flex: 1; font-size: 17px; min-width: 0; background: transparent; }

    .summary { position: sticky; top: 20px; padding: 18px; display: flex; flex-direction: column; gap: 12px; }
    .summary .row { display: flex; justify-content: space-between; color: var(--muted); }
    .total { border-top: 2px dashed var(--ink); padding-top: 14px; }
    .total small { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; }
    .total strong { display: block; font-size: 36px; letter-spacing: -.03em; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .validate {
      height: 60px; font-size: 17px; border-radius: 12px;
      background: var(--ok); border-color: var(--ok); color: #fff; width: 100%;
    }

    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
    .kpi { padding: 16px; display: flex; flex-direction: column; gap: 6px; }
    .kpi small { font-size: 12px; color: var(--muted); font-weight: 600; }
    .kpi strong { font-size: 26px; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .kpi em { font-style: normal; font-size: 12px; color: var(--muted); }
    .kpi.dark { background: var(--ink); color: #fff; }
    .kpi.dark small, .kpi.dark em { color: #bdbdbd; }

    .sechead {
      display: flex; justify-content: space-between; align-items: center;
      padding: 14px 16px; border-bottom: 1.5px solid var(--ink); gap: 10px;
    }
    .sechead h2, .sechead h3 { margin: 0; font-size: 15px; }
    .count { background: var(--danger); color: #fff; border-radius: 999px; font-size: 12px; padding: 1px 8px; }

    .filters { display: grid; grid-template-columns: 1fr 180px 180px; gap: 10px; padding: 14px; border-bottom: 1.5px solid var(--ink); }
    .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; padding: 16px; border-bottom: 1.5px solid var(--ink); }
    .sefoot {
      display: flex; justify-content: space-between; align-items: center;
      gap: 14px; padding: 16px; border-top: 1.5px solid var(--ink); flex-wrap: wrap;
    }
    .sefoot strong { font-size: 24px; font-variant-numeric: tabular-nums; }
    .two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

    #nouveauProduitBox {
      display: none; border: 1.5px solid var(--ink); border-radius: var(--r);
      padding: 16px; margin-top: 16px; background: var(--paper);
    }
    #nouveauProduitBox .grid-form {
      display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin: 12px 0;
    }

    @media (max-width: 900px) {
      .pos { grid-template-columns: 1fr; }
      .kpis { grid-template-columns: 1fr 1fr; }
      .filters { grid-template-columns: 1fr; }
      .meta { grid-template-columns: 1fr; }
      .two { grid-template-columns: 1fr; }
      #nouveauProduitBox .grid-form { grid-template-columns: 1fr; }
      .shell { padding: 12px; }
      table { display: block; overflow-x: auto; }
    }
  </style>
</head>
<body>
<?php
}

function renderNav(string $active): void
{
    $items = [
        'caisse'       => ['caisse.php', 'Caisse'],
        'ventes'       => ['ventes.php', 'Ventes'],
        'dashboard'    => ['dashboard.php', 'Tableau de bord'],
        'produits'     => ['produits.php', 'Produits'],
        'achats'       => ['achats.php', 'Entrées stock'],
        'fournisseurs' => ['fournisseurs.php', 'Fournisseurs'],
    ];
    ?>
  <header class="topbar">
    <a class="logo" href="caisse.php"><b>DR</b><span>Droguerie</span></a>
    <nav class="nav" aria-label="Navigation principale">
      <?php foreach ($items as $key => [$href, $label]): ?>
        <a href="<?= htmlspecialchars($href) ?>" class="<?= $active === $key ? 'active' : '' ?>">
          <?= htmlspecialchars($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </header>
<?php
}