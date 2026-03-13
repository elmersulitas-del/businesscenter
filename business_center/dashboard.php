<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";
require_login();

$user = current_user();

$totalItems = 0;
$totalStocks = 0;
$releasedToday = 0;
$lowStockItems = 0;

$res1 = $conn->query("SELECT COUNT(*) AS total FROM uniform_items");
if ($res1) {
    $totalItems = (int)($res1->fetch_assoc()['total'] ?? 0);
}

$res2 = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS total FROM uniform_items");
if ($res2) {
    $totalStocks = (int)($res2->fetch_assoc()['total'] ?? 0);
}

$res3 = $conn->query("SELECT COUNT(*) AS total FROM claims WHERE claim_date = CURDATE()");
if ($res3) {
    $releasedToday = (int)($res3->fetch_assoc()['total'] ?? 0);
}

$res4 = $conn->query("SELECT COUNT(*) AS total FROM uniform_items WHERE quantity <= reorder_level");
if ($res4) {
    $lowStockItems = (int)($res4->fetch_assoc()['total'] ?? 0);
}

$todayLabel = date('F d, Y');
$userInitial = strtoupper(substr($user['full_name'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Business Center</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
    }

    :root {
      --app-container: #f3f6fd;
      --main-color: #1f1c2e;
      --secondary-color: #4a4a4a;
      --link-color: #1f1c2e;
      --link-color-hover: #c3cff4;
      --link-color-active: #fff;
      --link-color-active-bg: #1f1c2e;
      --projects-section: #ffffff;
      --message-box-hover: #fafcff;
      --message-box-border: #e9ebf0;
      --button-bg: #1f1c24;
      --search-area-bg: #ffffff;
      --message-btn: #ffffff;
      --card-shadow: 0 2px 6px rgba(136,148,171,.2), 0 24px 20px -24px rgba(71,82,107,.1);
    }

    html.dark {
      --app-container: #111827;
      --main-color: #ffffff;
      --secondary-color: rgba(255,255,255,.8);
      --projects-section: #1f2937;
      --link-color: rgba(255,255,255,.8);
      --link-color-hover: rgba(195, 207, 244, 0.1);
      --link-color-active-bg: rgba(195, 207, 244, 0.2);
      --button-bg: #1f2937;
      --search-area-bg: #1f2937;
      --message-box-hover: #243244;
      --message-box-border: rgba(255,255,255,.1);
      --message-btn: rgba(195, 207, 244, 0.1);
      --card-shadow: none;
    }

    html, body {
      width: 100%;
      min-height: 100vh;
      margin: 0;
    }

    body {
      font-family: 'DM Sans', sans-serif;
      background-color: var(--app-container);
      color: var(--main-color);
    }

    button, a {
      cursor: pointer;
      font-family: inherit;
    }

    .app-container {
      width: 100%;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background-color: var(--app-container);
      transition: .2s;
    }

    .app-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      width: 100%;
      padding: 16px 24px;
      position: sticky;
      top: 0;
      z-index: 50;
      background: var(--app-container);
    }

    .app-header-left,
    .app-header-right {
      display: flex;
      align-items: center;
    }

    .app-header-left {
      flex-grow: 1;
      gap: 16px;
    }

    .app-header-right button,
    .app-header-right a {
      margin-left: 10px;
    }

    .app-icon {
      width: 26px;
      height: 2px;
      border-radius: 4px;
      background-color: var(--main-color);
      position: relative;
      display: inline-block;
      flex-shrink: 0;
    }

    .app-icon:before,
    .app-icon:after {
      content: '';
      position: absolute;
      width: 12px;
      height: 2px;
      border-radius: 4px;
      background-color: var(--main-color);
      left: 50%;
      transform: translateX(-50%);
    }

    .app-icon:before { top: -6px; }
    .app-icon:after { bottom: -6px; }

    .app-name {
      color: var(--main-color);
      margin: 0;
      font-size: 20px;
      line-height: 24px;
      font-weight: 700;
      white-space: nowrap;
    }

    .search-wrapper {
      border-radius: 20px;
      background-color: var(--search-area-bg);
      padding-right: 12px;
      height: 40px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      width: 100%;
      max-width: 420px;
      color: var(--secondary-color);
      box-shadow: var(--card-shadow);
      overflow: hidden;
      margin-left: 8px;
    }

    .search-input {
      border: none;
      flex: 1;
      outline: none;
      height: 100%;
      padding: 0 20px;
      font-size: 15px;
      background-color: var(--search-area-bg);
      color: var(--main-color);
    }

    .search-input::placeholder {
      color: var(--secondary-color);
      opacity: .7;
    }

    .mode-switch,
    .notification-btn {
      background-color: transparent;
      border: none;
      padding: 0;
      color: var(--main-color);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 32px;
      width: 32px;
    }

    .mode-switch.active .moon {
      fill: var(--main-color);
    }

    .profile-btn {
      padding: 0 0 0 12px;
      border: 0;
      background-color: transparent;
      display: flex;
      align-items: center;
      border-left: 2px solid rgba(148, 163, 184, 0.35);
      text-decoration: none;
    }

    .profile-avatar {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      margin-right: 8px;
      background: linear-gradient(135deg, #8b5cf6, #3b82f6);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 14px;
      flex-shrink: 0;
    }

    .profile-btn span {
      color: var(--main-color);
      font-size: 15px;
      line-height: 24px;
      font-weight: 700;
      white-space: nowrap;
    }

    .logout-link {
      text-decoration: none;
      background: #ef4444;
      color: #fff;
      padding: 10px 14px;
      border-radius: 12px;
      font-size: 14px;
      font-weight: 700;
      margin-left: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .logout-link:hover {
      background: #dc2626;
    }

    .app-content {
      display: flex;
      flex: 1;
      overflow: hidden;
      padding: 16px 24px 24px 0;
      gap: 24px;
    }

    .app-sidebar {
      padding: 20px 16px;
      display: flex;
      flex-direction: column;
      align-items: center;
      width: 88px;
      flex-shrink: 0;
    }

    .app-sidebar-link {
      color: var(--link-color);
      margin: 10px 0;
      transition: .2s;
      border-radius: 18px;
      width: 48px;
      height: 48px;
      display: flex;
      justify-content: center;
      align-items: center;
      text-decoration: none;
      position: relative;
    }

    .app-sidebar-link:hover {
      background-color: var(--link-color-hover);
      color: var(--link-color-active);
    }

    .app-sidebar-link.active {
      background-color: var(--link-color-active-bg);
      color: var(--link-color-active);
    }

    .app-sidebar-link .tooltip {
      position: absolute;
      left: 60px;
      white-space: nowrap;
      background: var(--projects-section);
      color: var(--main-color);
      padding: 8px 12px;
      border-radius: 10px;
      font-size: 12px;
      font-weight: 600;
      box-shadow: var(--card-shadow);
      opacity: 0;
      pointer-events: none;
      transform: translateY(4px);
      transition: .2s;
    }

    .app-sidebar-link:hover .tooltip {
      opacity: 1;
      transform: translateY(0);
    }

    .projects-section {
      flex: 1;
      background-color: var(--projects-section);
      border-radius: 32px;
      padding: 28px 28px 24px;
      overflow: auto;
      display: flex;
      flex-direction: column;
      min-width: 0;
    }

    .projects-section-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      color: var(--main-color);
      gap: 16px;
    }

    .projects-section-header p {
      font-size: 26px;
      line-height: 32px;
      font-weight: 700;
      opacity: .95;
      margin: 0;
      color: var(--main-color);
    }

    .projects-section-header .time {
      font-size: 18px;
      color: var(--secondary-color);
    }

    .projects-section-line {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: 28px;
      gap: 18px;
      flex-wrap: wrap;
    }

    .projects-status {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
    }

    .item-status {
      display: flex;
      flex-direction: column;
      min-width: 140px;
      background: rgba(148, 163, 184, 0.08);
      border-radius: 18px;
      padding: 14px 16px;
    }

    .status-number {
      font-size: 24px;
      line-height: 30px;
      font-weight: 700;
      color: var(--main-color);
    }

    .status-type {
      color: var(--secondary-color);
      font-size: 14px;
      margin-top: 2px;
    }

    .view-actions {
      display: flex;
      align-items: center;
    }

    .view-btn {
      width: 38px;
      height: 38px;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 6px;
      border-radius: 10px;
      background-color: transparent;
      border: none;
      color: var(--main-color);
      margin-left: 8px;
      transition: .2s;
    }

    .view-btn.active {
      background-color: var(--link-color-active-bg);
      color: var(--link-color-active);
    }

    .view-btn:not(.active):hover {
      background-color: var(--link-color-hover);
      color: var(--link-color-active);
    }

    .project-boxes {
      margin: 0 -8px;
    }

    .project-boxes.jsGridView {
      display: flex;
      flex-wrap: wrap;
    }

    .project-boxes.jsGridView .project-box-wrapper {
      width: 50%;
    }

    .project-boxes.jsListView .project-box-wrapper {
      width: 100%;
    }

    .project-boxes.jsListView .project-box {
      display: flex;
      gap: 18px;
      align-items: flex-start;
      border-radius: 18px;
    }

    .project-boxes.jsListView .project-box-content-header {
      text-align: left;
      min-width: 180px;
    }

    .project-boxes.jsListView .box-progress-wrapper {
      flex: 1;
      margin-top: 6px;
    }

    .project-boxes.jsListView .project-box-footer {
      border-top: none;
      padding-top: 0;
      min-width: 160px;
      flex-direction: column;
      align-items: flex-start;
      gap: 12px;
    }

    .project-box-wrapper {
      padding: 8px;
      transition: .2s;
    }

    .project-box {
      border-radius: 30px;
      padding: 18px;
      background-color: var(--main-color-card, #dbf6fd);
      height: 100%;
    }

    .project-box-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
      color: var(--main-color);
    }

    .project-box-header span {
      color: #4A4A4A;
      opacity: .75;
      font-size: 14px;
      line-height: 16px;
    }

    html.dark .project-box-header span {
      color: rgba(255,255,255,.8);
    }

    .project-btn-more {
      padding: 0;
      width: 24px;
      height: 24px;
      background-color: transparent;
      border: none;
      color: var(--main-color);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .project-box-content-header {
      text-align: center;
      margin-bottom: 16px;
    }

    .project-box-content-header p {
      margin: 0;
    }

    .box-content-header {
      font-size: 17px;
      line-height: 24px;
      font-weight: 700;
      opacity: .85;
    }

    .box-content-subheader {
      font-size: 14px;
      line-height: 22px;
      opacity: .75;
      margin-top: 4px !important;
    }

    .box-progress-header {
      font-size: 14px;
      font-weight: 700;
      line-height: 16px;
      margin: 0;
    }

    .box-progress-bar {
      width: 100%;
      height: 6px;
      border-radius: 10px;
      overflow: hidden;
      background-color: rgba(255,255,255,0.7);
      margin: 10px 0 8px;
    }

    .box-progress {
      display: block;
      height: 100%;
      border-radius: 10px;
    }

    .box-progress-percentage {
      text-align: right;
      margin: 0;
      font-size: 14px;
      font-weight: 700;
      line-height: 16px;
    }

    .project-box-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-top: 16px;
      margin-top: 16px;
      border-top: 1px solid rgba(255,255,255,0.65);
      gap: 10px;
    }

    .participants {
      display: flex;
      align-items: center;
    }

    .participants img,
    .participant-text {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      overflow: hidden;
      object-fit: cover;
      border: 2px solid rgba(255,255,255,0.75);
      background: rgba(255,255,255,0.75);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      font-weight: 700;
      color: #334155;
    }

    .participants > *:not(:first-child) {
      margin-left: -8px;
    }

    .days-left {
      background-color: rgba(255,255,255,0.7);
      font-size: 12px;
      border-radius: 20px;
      flex-shrink: 0;
      padding: 6px 14px;
      font-weight: 700;
    }

    .messages-section {
      flex-shrink: 0;
      background-color: var(--projects-section);
      flex: 0 0 340px;
      width: 340px;
      border-radius: 30px;
      position: relative;
      overflow: auto;
      transition: all 300ms cubic-bezier(0.19, 1, 0.56, 1);
      padding-bottom: 20px;
    }

    .messages-close {
      position: absolute;
      top: 12px;
      right: 12px;
      z-index: 3;
      border: none;
      background-color: transparent;
      color: var(--main-color);
      display: none;
    }

    .messages-section .projects-section-header {
      position: sticky;
      top: 0;
      z-index: 1;
      padding: 28px 24px 14px 24px;
      background-color: var(--projects-section);
      margin-bottom: 0;
    }

    .messages {
      padding: 0 0 8px;
    }

    .message-box {
      border-top: 1px solid var(--message-box-border);
      padding: 16px;
      display: flex;
      align-items: flex-start;
      width: 100%;
      gap: 12px;
    }

    .message-box:hover {
      background-color: var(--message-box-hover);
      border-top-color: var(--link-color-hover);
    }

    .message-avatar {
      border-radius: 50%;
      width: 42px;
      height: 42px;
      flex-shrink: 0;
      background: linear-gradient(135deg, #60a5fa, #8b5cf6);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 14px;
    }

    .message-content {
      width: 100%;
    }

    .message-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 100%;
      gap: 8px;
    }

    .message-header .name {
      font-size: 15px;
      line-height: 22px;
      font-weight: 700;
      color: var(--main-color);
      margin: 0;
    }

    .message-line {
      font-size: 13px;
      line-height: 20px;
      margin: 8px 0;
      color: var(--secondary-color);
      opacity: .8;
    }

    .message-line.time {
      text-align: right;
      margin-bottom: 0;
      font-size: 12px;
    }

    .messages-btn {
      border-radius: 10px 0 0 10px;
      position: absolute;
      right: 0;
      top: 72px;
      background-color: var(--message-btn);
      border: none;
      color: var(--main-color);
      justify-content: center;
      align-items: center;
      padding: 6px;
      display: none;
      box-shadow: var(--card-shadow);
    }

    .welcome-note {
      margin-top: 18px;
      padding: 18px 20px;
      background: rgba(99, 102, 241, 0.08);
      border-radius: 18px;
      color: var(--secondary-color);
      font-size: 14px;
      line-height: 1.6;
    }

    @media screen and (max-width: 1200px) {
      .project-boxes.jsGridView .project-box-wrapper {
        width: 100%;
      }
    }

    @media screen and (max-width: 980px) {
      .app-content {
        gap: 16px;
      }

      .messages-section {
        flex-basis: 300px;
        width: 300px;
      }
    }

    @media screen and (max-width: 880px) {
      .messages-section {
        transform: translateX(100%);
        position: fixed;
        right: 12px;
        top: 86px;
        opacity: 0;
        z-index: 60;
        height: calc(100vh - 100px);
        width: min(360px, calc(100vw - 24px));
      }

      .messages-section.show {
        transform: translateX(0);
        opacity: 1;
      }

      .messages-close {
        display: block;
      }

      .messages-btn {
        display: flex;
      }
    }

    @media screen and (max-width: 720px) {
      .app-name,
      .profile-btn span,
      .search-wrapper {
        display: none;
      }

      .app-header {
        padding: 14px 16px;
      }

      .app-content {
        padding: 12px 16px 16px 0;
      }

      .projects-section-header {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    @media screen and (max-width: 520px) {
      .app-sidebar {
        display: none;
      }

      .app-content {
        padding: 12px;
      }

      .projects-section {
        padding: 22px 16px 18px;
        border-radius: 24px;
      }

      .projects-section-header p,
      .projects-section-header .time {
        font-size: 18px;
      }

      .item-status {
        min-width: calc(50% - 7px);
      }

      .profile-avatar {
        width: 28px;
        height: 28px;
        font-size: 12px;
        margin-right: 0;
      }

      .logout-link {
        padding: 8px 10px;
        font-size: 12px;
      }
    }
  </style>
</head>
<body>
  <div class="app-container">
    <div class="app-header">
      <div class="app-header-left">
        <span class="app-icon"></span>
        <p class="app-name">Business Center</p>

        <div class="search-wrapper">
          <input class="search-input" type="text" placeholder="Dashboard overview" readonly>
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="M21 21l-4.35-4.35"></path>
          </svg>
        </div>
      </div>

      <div class="app-header-right">
        <button class="mode-switch" title="Switch Theme">
          <svg class="moon" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" width="24" height="24" viewBox="0 0 24 24">
            <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
          </svg>
        </button>

        <button class="notification-btn" title="Notifications">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
          </svg>
        </button>

        <div class="profile-btn">
          <div class="profile-avatar"><?php echo htmlspecialchars($userInitial); ?></div>
          <span><?php echo htmlspecialchars($user['full_name']); ?></span>
        </div>

        <a href="logout.php" class="logout-link">Logout</a>
      </div>

      <button class="messages-btn" title="Open panel">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
        </svg>
      </button>
    </div>

    <div class="app-content">
      <div class="app-sidebar">
        <a href="dashboard.php" class="app-sidebar-link active" title="Dashboard">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span class="tooltip">Dashboard</span>
        </a>

        <a href="inventory.php" class="app-sidebar-link" title="Uniform Inventory">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
            <polyline points="7.5 4.21 12 6.81 16.5 4.21"></polyline>
            <polyline points="7.5 19.79 7.5 14.6 3 12"></polyline>
            <polyline points="21 12 16.5 14.6 16.5 19.79"></polyline>
            <polyline points="12 22.08 12 17"></polyline>
          </svg>
          <span class="tooltip">Uniform Inventory</span>
        </a>

        <a href="release_uniform.php" class="app-sidebar-link" title="Release Uniform">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
            <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
          </svg>
          <span class="tooltip">Release Uniform</span>
        </a>

        <a href="transactions.php" class="app-sidebar-link" title="Transactions">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
            <line x1="12" y1="1" x2="12" y2="23"></line>
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14.5a3.5 3.5 0 0 1 0 7H6"></path>
          </svg>
          <span class="tooltip">Transactions</span>
        </a>

        <a href="monthly_transaction_summary.php" class="app-sidebar-link" title="Monthly Summary">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
            <path d="M3 3v18h18"></path>
            <path d="M18 17V9"></path>
            <path d="M13 17V5"></path>
            <path d="M8 17v-3"></path>
          </svg>
          <span class="tooltip">Monthly Summary</span>
        </a>

        <a href="stock_in.php" class="app-sidebar-link" title="Stock In">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
            <path d="M12 19V5"></path>
            <path d="M5 12l7-7 7 7"></path>
          </svg>
          <span class="tooltip">Stock In</span>
        </a>
      </div>

      <div class="projects-section">
        <div class="projects-section-header">
          <p>Dashboard</p>
          <p class="time"><?php echo htmlspecialchars($todayLabel); ?></p>
        </div>

        <div class="projects-section-line">
          <div class="projects-status">
            <div class="item-status">
              <span class="status-number"><?php echo $totalItems; ?></span>
              <span class="status-type">Uniform Items</span>
            </div>

            <div class="item-status">
              <span class="status-number"><?php echo $totalStocks; ?></span>
              <span class="status-type">Total Stocks</span>
            </div>

            <div class="item-status">
              <span class="status-number"><?php echo $releasedToday; ?></span>
              <span class="status-type">Released Today</span>
            </div>

            <div class="item-status">
              <span class="status-number"><?php echo $lowStockItems; ?></span>
              <span class="status-type">Low Stock Items</span>
            </div>
          </div>

          <div class="view-actions">
            <button class="view-btn list-view" title="List View">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="8" y1="6" x2="21" y2="6"></line>
                <line x1="8" y1="12" x2="21" y2="12"></line>
                <line x1="8" y1="18" x2="21" y2="18"></line>
                <line x1="3" y1="6" x2="3.01" y2="6"></line>
                <line x1="3" y1="12" x2="3.01" y2="12"></line>
                <line x1="3" y1="18" x2="3.01" y2="18"></line>
              </svg>
            </button>

            <button class="view-btn grid-view active" title="Grid View">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
              </svg>
            </button>
          </div>
        </div>

        <div class="project-boxes jsGridView">
          <div class="project-box-wrapper">
            <div class="project-box" style="background-color: #fee4cb;">
              <div class="project-box-header">
                <span>Inventory Overview</span>
                <button class="project-btn-more" type="button">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="1"></circle>
                    <circle cx="12" cy="5" r="1"></circle>
                    <circle cx="12" cy="19" r="1"></circle>
                  </svg>
                </button>
              </div>
              <div class="project-box-content-header">
                <p class="box-content-header">Total Uniform Items</p>
                <p class="box-content-subheader">All recorded uniform entries</p>
              </div>
              <div class="box-progress-wrapper">
                <p class="box-progress-header">Current Count</p>
                <div class="box-progress-bar">
                  <span class="box-progress" style="width: 100%; background-color: #ff942e;"></span>
                </div>
                <p class="box-progress-percentage"><?php echo $totalItems; ?></p>
              </div>
              <div class="project-box-footer">
                <div class="participants">
                  <div class="participant-text">UI</div>
                  <div class="participant-text">DB</div>
                </div>
                <div class="days-left" style="color: #ff942e;">Inventory</div>
              </div>
            </div>
          </div>

          <div class="project-box-wrapper">
            <div class="project-box" style="background-color: #e9e7fd;">
              <div class="project-box-header">
                <span>Stock Monitoring</span>
                <button class="project-btn-more" type="button">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="1"></circle>
                    <circle cx="12" cy="5" r="1"></circle>
                    <circle cx="12" cy="19" r="1"></circle>
                  </svg>
                </button>
              </div>
              <div class="project-box-content-header">
                <p class="box-content-header">Total Stocks</p>
                <p class="box-content-subheader">Available quantity across all items</p>
              </div>
              <div class="box-progress-wrapper">
                <p class="box-progress-header">Stock Level</p>
                <div class="box-progress-bar">
                  <span class="box-progress" style="width: 100%; background-color: #4f3ff0;"></span>
                </div>
                <p class="box-progress-percentage"><?php echo $totalStocks; ?></p>
              </div>
              <div class="project-box-footer">
                <div class="participants">
                  <div class="participant-text">ST</div>
                  <div class="participant-text">IN</div>
                </div>
                <div class="days-left" style="color: #4f3ff0;">Stocks</div>
              </div>
            </div>
          </div>

          <div class="project-box-wrapper">
            <div class="project-box" style="background-color: #d5deff;">
              <div class="project-box-header">
                <span>Daily Transactions</span>
                <button class="project-btn-more" type="button">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="1"></circle>
                    <circle cx="12" cy="5" r="1"></circle>
                    <circle cx="12" cy="19" r="1"></circle>
                  </svg>
                </button>
              </div>
              <div class="project-box-content-header">
                <p class="box-content-header">Released Today</p>
                <p class="box-content-subheader">Claims processed for today</p>
              </div>
              <div class="box-progress-wrapper">
                <p class="box-progress-header">Today</p>
                <div class="box-progress-bar">
                  <span class="box-progress" style="width: <?php echo min(100, max(8, $releasedToday * 10)); ?>%; background-color: #4067f9;"></span>
                </div>
                <p class="box-progress-percentage"><?php echo $releasedToday; ?></p>
              </div>
              <div class="project-box-footer">
                <div class="participants">
                  <div class="participant-text">TR</div>
                  <div class="participant-text">OR</div>
                </div>
                <div class="days-left" style="color: #4067f9;">Today</div>
              </div>
            </div>
          </div>

          <div class="project-box-wrapper">
            <div class="project-box" style="background-color: #ffd3e2;">
              <div class="project-box-header">
                <span>Reorder Alerts</span>
                <button class="project-btn-more" type="button">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="1"></circle>
                    <circle cx="12" cy="5" r="1"></circle>
                    <circle cx="12" cy="19" r="1"></circle>
                  </svg>
                </button>
              </div>
              <div class="project-box-content-header">
                <p class="box-content-header">Low Stock Items</p>
                <p class="box-content-subheader">Items needing restock attention</p>
              </div>
              <div class="box-progress-wrapper">
                <p class="box-progress-header">Alert Count</p>
                <div class="box-progress-bar">
                  <span class="box-progress" style="width: <?php echo min(100, max(8, $lowStockItems * 10)); ?>%; background-color: #df3670;"></span>
                </div>
                <p class="box-progress-percentage"><?php echo $lowStockItems; ?></p>
              </div>
              <div class="project-box-footer">
                <div class="participants">
                  <div class="participant-text">AL</div>
                  <div class="participant-text">RT</div>
                </div>
                <div class="days-left" style="color: #df3670;">Attention</div>
              </div>
            </div>
          </div>
        </div>

        <div class="welcome-note">
          Welcome to the Business Center Uniform Management System. This dashboard now uses the new modern theme from your CodePen design and keeps your actual system data.
        </div>
      </div>

      <div class="messages-section">
        <button class="messages-close" type="button">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="15" y1="9" x2="9" y2="15"></line>
            <line x1="9" y1="9" x2="15" y2="15"></line>
          </svg>
        </button>

        <div class="projects-section-header">
          <p>Quick Menu</p>
        </div>

        <div class="messages">
          <div class="message-box">
            <div class="message-avatar">IN</div>
            <div class="message-content">
              <div class="message-header">
                <div class="name">Uniform Inventory</div>
              </div>
              <p class="message-line">Manage item records, quantities, prices, sizes, and reorder levels.</p>
              <p class="message-line time"><a href="inventory.php" style="color: inherit; text-decoration: none; font-weight: 700;">Open page</a></p>
            </div>
          </div>

          <div class="message-box">
            <div class="message-avatar">RU</div>
            <div class="message-content">
              <div class="message-header">
                <div class="name">Release Uniform</div>
              </div>
              <p class="message-line">Process uniform releasing and record student transaction details.</p>
              <p class="message-line time"><a href="release_uniform.php" style="color: inherit; text-decoration: none; font-weight: 700;">Open page</a></p>
            </div>
          </div>

          <div class="message-box">
            <div class="message-avatar">TR</div>
            <div class="message-content">
              <div class="message-header">
                <div class="name">Transactions</div>
              </div>
              <p class="message-line">Review released uniforms, monitor filters, export, and print reports.</p>
              <p class="message-line time"><a href="transactions.php" style="color: inherit; text-decoration: none; font-weight: 700;">Open page</a></p>
            </div>
          </div>

          <div class="message-box">
            <div class="message-avatar">MS</div>
            <div class="message-content">
              <div class="message-header">
                <div class="name">Monthly Summary</div>
              </div>
              <p class="message-line">View monthly totals for transactions, quantities, and sales reports.</p>
              <p class="message-line time"><a href="monthly_transaction_summary.php" style="color: inherit; text-decoration: none; font-weight: 700;">Open page</a></p>
            </div>
          </div>

          <div class="message-box">
            <div class="message-avatar">SI</div>
            <div class="message-content">
              <div class="message-header">
                <div class="name">Stock In</div>
              </div>
              <p class="message-line">Add new stock entries and monitor incoming inventory movement.</p>
              <p class="message-line time"><a href="stock_in.php" style="color: inherit; text-decoration: none; font-weight: 700;">Open page</a></p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var modeSwitch = document.querySelector('.mode-switch');
      var listView = document.querySelector('.list-view');
      var gridView = document.querySelector('.grid-view');
      var projectsList = document.querySelector('.project-boxes');
      var messagesBtn = document.querySelector('.messages-btn');
      var messagesClose = document.querySelector('.messages-close');
      var messagesSection = document.querySelector('.messages-section');

      var savedTheme = localStorage.getItem('bc_theme');
      if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark');
        modeSwitch.classList.add('active');
      }

      modeSwitch.addEventListener('click', function () {
        document.documentElement.classList.toggle('dark');
        modeSwitch.classList.toggle('active');

        if (document.documentElement.classList.contains('dark')) {
          localStorage.setItem('bc_theme', 'dark');
        } else {
          localStorage.setItem('bc_theme', 'light');
        }
      });

      listView.addEventListener('click', function () {
        gridView.classList.remove('active');
        listView.classList.add('active');
        projectsList.classList.remove('jsGridView');
        projectsList.classList.add('jsListView');
      });

      gridView.addEventListener('click', function () {
        gridView.classList.add('active');
        listView.classList.remove('active');
        projectsList.classList.remove('jsListView');
        projectsList.classList.add('jsGridView');
      });

      if (messagesBtn) {
        messagesBtn.addEventListener('click', function () {
          messagesSection.classList.add('show');
        });
      }

      if (messagesClose) {
        messagesClose.addEventListener('click', function () {
          messagesSection.classList.remove('show');
        });
      }
    });
  </script>
</body>
</html>