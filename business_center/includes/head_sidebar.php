<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<div class="app-sidebar">

<a href="head_dashboard.php"
class="app-sidebar-link <?php echo $currentPage === 'head_dashboard.php' ? 'active' : ''; ?>"
title="Overview">

<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
fill="none" stroke="currentColor" stroke-width="2"
stroke-linecap="round" stroke-linejoin="round"
viewBox="0 0 24 24">
<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
<polyline points="9 22 9 12 15 12 15 22"/>
</svg>

<span class="tooltip">Overview</span>
</a>


<a href="head_sales.php"
class="app-sidebar-link <?php echo $currentPage === 'head_sales.php' ? 'active' : ''; ?>"
title="Sales">

<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
fill="none" stroke="currentColor" stroke-width="2"
stroke-linecap="round" stroke-linejoin="round"
viewBox="0 0 24 24">
<line x1="12" y1="1" x2="12" y2="23"/>
<path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14.5a3.5 3.5 0 0 1 0 7H6"/>
</svg>

<span class="tooltip">Sales</span>
</a>


<a href="head_inventory.php"
class="app-sidebar-link <?php echo $currentPage === 'head_inventory.php' ? 'active' : ''; ?>"
title="Inventory">

<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
fill="none" stroke="currentColor" stroke-width="2"
stroke-linecap="round" stroke-linejoin="round"
viewBox="0 0 24 24">
<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4A2 2 0 0 0 21 16z"/>
</svg>

<span class="tooltip">Inventory</span>
</a>


<a href="profit_report.php"
class="app-sidebar-link <?php echo $currentPage === 'profit_report.php' ? 'active' : ''; ?>"
title="Profit">

<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
fill="none" stroke="currentColor" stroke-width="2"
stroke-linecap="round" stroke-linejoin="round"
viewBox="0 0 24 24">
<path d="M3 3v18h18"/>
<path d="M18 17V9"/>
<path d="M13 17V5"/>
<path d="M8 17v-3"/>
</svg>

<span class="tooltip">Profit</span>
</a>

</div>