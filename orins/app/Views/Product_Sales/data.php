<?php
$bulan_id = [
   1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
   'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

function ps_label_bulan($bln, $bulan_id)
{
   $y = substr($bln, 0, 4);
   $m = (int) substr($bln, 5, 2);
   return $bulan_id[$m] . " " . $y;
}

$tokoNama = fn($idt) => isset($this->dToko[$idt]['nama_toko']) ? $this->dToko[$idt]['nama_toko'] : ('Toko ' . $idt);

/* ---------- Per Toko (bulan x harga) + data chart ---------- */
$byToko = [];
foreach ($data['rows'] as $r) {
   $byToko[(int) $r['id_toko']][$r['bln']][] = $r;
}
ksort($byToko);

$grandQty = 0;
$grandTotal = 0;

$allMonths = [];
foreach ($byToko as $months) {
   foreach ($months as $bln => $rows) {
      $allMonths[$bln] = true;
   }
}
$allMonths = array_keys($allMonths);
sort($allMonths);

$chartLabels = array_map(fn($m) => ps_label_bulan($m, $bulan_id), $allMonths);

$chartDatasets = [];
foreach ($byToko as $idt => $months) {
   $tot = [];
   $net = [];
   $free = [];
   foreach ($allMonths as $bln) {
      $t = 0.0;
      $n = 0;
      $f = 0;
      foreach (($months[$bln] ?? []) as $r) {
         $q = (int) $r['qty'];
         $t += (float) $r['total'];
         if ((float) $r['harga'] == 0) {
            $f += $q;
         } else {
            $n += $q;
         }
      }
      $tot[] = $t;
      $net[] = $n;
      $free[] = $f;
      $grandTotal += $t;
      $grandQty += $n + $f;
   }
   $chartDatasets[] = ['label' => $tokoNama($idt), 'data' => $tot, 'qtyNet' => $net, 'qtyFree' => $free];
}

/* ---------- Per Pelanggan (bulan x toko x pelanggan) ---------- */
$pelByBulan = [];
foreach (($data['pelanggan'] ?? []) as $r) {
   $pelByBulan[$r['bln']][(int) $r['id_toko']][] = $r;
}
ksort($pelByBulan);

$pelGrandOrder = 0;
$pelGrandQty = 0;
$pelGrandTotal = 0;
foreach (($data['pelanggan'] ?? []) as $r) {
   $pelGrandOrder += (int) $r['order'];
   $pelGrandQty += (int) $r['qty'];
   $pelGrandTotal += (float) $r['total'];
}

$safeProduk = trim(preg_replace('/[^A-Za-z0-9]+/', '-', strtoupper($data['produk'])), '-');
$chartFilename = "PRODUCT-SALES-" . $safeProduk . "-" . $data['range']['from'] . "_to_" . $data['range']['to'] . ".png";
?>

<?php if ($data['error'] !== "") { ?>
   <div class="alert alert-warning m-2"><?= htmlspecialchars($data['error']) ?></div>
<?php } else { ?>
   <div class="row mb-1 mx-0">
      <div class="col">
         <small class="fw-bold text-primary"><?= htmlspecialchars(strtoupper($data['produk'])) ?></small>
         <small class="text-muted">— <?= htmlspecialchars($data['range']['from']) ?> s/d <?= htmlspecialchars($data['range']['to']) ?> · semua toko</small>
      </div>
   </div>

   <?php if (count($data['rows']) == 0) { ?>
      <div class="text-muted small p-3">Tidak ada data pada periode ini.</div>
   <?php } else { ?>
      <ul class="nav nav-tabs mt-2" role="tablist">
         <li class="nav-item" role="presentation">
            <button class="nav-link active" id="psTabChartBtn" data-bs-toggle="tab" data-bs-target="#psTabChart" type="button" role="tab">Chart</button>
         </li>
         <li class="nav-item" role="presentation">
            <button class="nav-link" id="psTabTokoBtn" data-bs-toggle="tab" data-bs-target="#psTabToko" type="button" role="tab">Per Toko</button>
         </li>
         <li class="nav-item" role="presentation">
            <button class="nav-link" id="psTabPelBtn" data-bs-toggle="tab" data-bs-target="#psTabPelanggan" type="button" role="tab">Per Pelanggan</button>
         </li>
      </ul>

      <div class="tab-content border border-top-0 rounded-bottom p-2">
         <!-- ============ TAB CHART ============ -->
         <div class="tab-pane fade show active" id="psTabChart" role="tabpanel">
            <div class="card shadow-sm mb-2">
               <div class="card-header py-2">
                  <small class="fw-bold">Subtotal per Bulan × Toko</small>
                  <button type="button" class="btn btn-sm btn-outline-primary float-end" onclick="window.psChartDownload()">
                     <i class="fa-solid fa-download"></i> Download Gambar
                  </button>
               </div>
               <div class="card-body py-2">
                  <div class="small text-muted mb-2">
                     <span class="me-3"><span style="display:inline-block;width:12px;height:12px;background:rgba(49,147,223,0.55);border:1px solid rgba(49,147,223,1);vertical-align:middle;"></span> Tiap bulan punya beberapa balok (satu per toko) = Subtotal (Rp)</span>
                     <span class="me-3"><b style="color:#04871e;">Angka hijau</b> = Qty berbayar (bersih)</span>
                     <span><b style="color:#dc3545;">Angka merah</b> = Qty gratis (harga 0 / tertutup Extra Diskon)</span>
                  </div>
                  <div style="position: relative; height: 280px;">
                     <canvas id="psChart"></canvas>
                  </div>
               </div>
            </div>
         </div>

         <!-- ============ TAB PER TOKO ============ -->
         <div class="tab-pane fade" id="psTabToko" role="tabpanel">
            <div class="table-responsive">
               <table class="table table-sm text-sm mb-0">
                  <thead class="table-light">
                     <tr>
                        <th>Harga</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Total</th>
                     </tr>
                  </thead>
                  <tbody>
                     <?php foreach ($byToko as $idt => $months) {
                        $tokoQty = 0;
                        $tokoTotal = 0;
                        foreach ($months as $rows) {
                           foreach ($rows as $r) {
                              $tokoQty += (int) $r['qty'];
                              $tokoTotal += (float) $r['total'];
                           }
                        } ?>
                        <tr class="table-primary">
                           <td colspan="3" class="fw-bold"><?= htmlspecialchars($tokoNama($idt)) ?></td>
                        </tr>
                        <?php foreach ($months as $bln => $rows) {
                           $subQty = 0;
                           $subTotal = 0; ?>
                           <tr class="table-secondary">
                              <td colspan="3" class="fw-bold"><?= ps_label_bulan($bln, $bulan_id) ?></td>
                           </tr>
                           <?php foreach ($rows as $r) {
                              $subQty += (int) $r['qty'];
                              $subTotal += (float) $r['total'];
                              $harga = (float) $r['harga']; ?>
                              <tr>
                                 <td>
                                    <?= number_format($harga, 0, ',', '.') ?>
                                    <?= $harga == 0 ? '<span class="badge bg-success ms-1">GRATIS</span>' : '' ?>
                                 </td>
                                 <td class="text-end"><?= number_format((int) $r['qty'], 0, ',', '.') ?></td>
                                 <td class="text-end"><?= number_format((float) $r['total'], 0, ',', '.') ?></td>
                              </tr>
                           <?php } ?>
                           <tr class="fw-bold">
                              <td class="text-end">Subtotal <?= ps_label_bulan($bln, $bulan_id) ?></td>
                              <td class="text-end"><?= number_format($subQty, 0, ',', '.') ?></td>
                              <td class="text-end"><?= number_format($subTotal, 0, ',', '.') ?></td>
                           </tr>
                        <?php } ?>
                        <tr class="fw-bold table-warning">
                           <td class="text-end">Subtotal <?= htmlspecialchars($tokoNama($idt)) ?></td>
                           <td class="text-end"><?= number_format($tokoQty, 0, ',', '.') ?></td>
                           <td class="text-end"><?= number_format($tokoTotal, 0, ',', '.') ?></td>
                        </tr>
                     <?php } ?>
                  </tbody>
                  <tfoot>
                     <tr class="table-primary fw-bold">
                        <td class="text-end">TOTAL SEMUA TOKO</td>
                        <td class="text-end"><?= number_format($grandQty, 0, ',', '.') ?></td>
                        <td class="text-end"><?= number_format($grandTotal, 0, ',', '.') ?></td>
                     </tr>
                  </tfoot>
               </table>
            </div>
         </div>

         <!-- ============ TAB PER PELANGGAN ============ -->
         <div class="tab-pane fade" id="psTabPelanggan" role="tabpanel">
            <?php if (count($data['pelanggan']) == 0) { ?>
               <div class="text-muted small p-3">Tidak ada data pelanggan pada periode ini.</div>
            <?php } else { ?>
               <div class="table-responsive">
                  <table class="table table-sm text-sm mb-0">
                     <thead class="table-light">
                        <tr>
                           <th>Pelanggan</th>
                           <th class="text-end">Order</th>
                           <th class="text-end">Qty</th>
                           <th class="text-end">Nilai</th>
                        </tr>
                     </thead>
                     <tbody>
                        <?php foreach ($pelByBulan as $bln => $tokos) {
                           $blnOrder = 0;
                           $blnQty = 0;
                           $blnTotal = 0; ?>
                           <tr class="table-primary">
                              <td colspan="4" class="fw-bold"><?= ps_label_bulan($bln, $bulan_id) ?></td>
                           </tr>
                           <?php foreach ($tokos as $idt => $rows) {
                              $tokoOrder = 0;
                              $tokoQty = 0;
                              $tokoTotal = 0; ?>
                              <tr class="table-secondary">
                                 <td colspan="4" class="fw-bold"><?= htmlspecialchars($rows[0]['toko']) ?></td>
                              </tr>
                              <?php foreach ($rows as $r) {
                                 $tokoOrder += (int) $r['order'];
                                 $tokoQty += (int) $r['qty'];
                                 $tokoTotal += (float) $r['total']; ?>
                                 <tr>
                                    <td class="ps-3"><?= htmlspecialchars($r['pelanggan']) ?></td>
                                    <td class="text-end"><?= number_format((int) $r['order'], 0, ',', '.') ?>x</td>
                                    <td class="text-end"><?= number_format((int) $r['qty'], 0, ',', '.') ?></td>
                                    <td class="text-end"><?= number_format((float) $r['total'], 0, ',', '.') ?></td>
                                 </tr>
                              <?php } ?>
                              <tr class="fw-bold">
                                 <td class="text-end">Subtotal <?= htmlspecialchars($rows[0]['toko']) ?></td>
                                 <td class="text-end"><?= number_format($tokoOrder, 0, ',', '.') ?>x</td>
                                 <td class="text-end"><?= number_format($tokoQty, 0, ',', '.') ?></td>
                                 <td class="text-end"><?= number_format($tokoTotal, 0, ',', '.') ?></td>
                              </tr>
                              <?php $blnOrder += $tokoOrder;
                              $blnQty += $tokoQty;
                              $blnTotal += $tokoTotal; ?>
                           <?php } ?>
                           <tr class="fw-bold table-warning">
                              <td class="text-end">Subtotal <?= ps_label_bulan($bln, $bulan_id) ?></td>
                              <td class="text-end"><?= number_format($blnOrder, 0, ',', '.') ?>x</td>
                              <td class="text-end"><?= number_format($blnQty, 0, ',', '.') ?></td>
                              <td class="text-end"><?= number_format($blnTotal, 0, ',', '.') ?></td>
                           </tr>
                        <?php } ?>
                     </tbody>
                     <tfoot>
                        <tr class="table-primary fw-bold">
                           <td class="text-end">TOTAL SEMUA</td>
                           <td class="text-end"><?= number_format($pelGrandOrder, 0, ',', '.') ?>x</td>
                           <td class="text-end"><?= number_format($pelGrandQty, 0, ',', '.') ?></td>
                           <td class="text-end"><?= number_format($pelGrandTotal, 0, ',', '.') ?></td>
                        </tr>
                     </tfoot>
                  </table>
               </div>
            <?php } ?>
         </div>
      </div>

      <script>
         (function() {
            var labels = <?= json_encode($chartLabels) ?>;
            var rawDatasets = <?= json_encode($chartDatasets) ?>;
            var palette = [
               ['rgba(49,147,223,0.65)', 'rgba(49,147,223,1)'],
               ['rgba(114,82,181,0.65)', 'rgba(114,82,181,1)'],
               ['rgba(4,135,30,0.6)', 'rgba(4,135,30,1)'],
               ['rgba(220,53,69,0.6)', 'rgba(220,53,69,1)'],
               ['rgba(255,159,64,0.65)', 'rgba(230,130,40,1)'],
               ['rgba(23,162,184,0.65)', 'rgba(23,162,184,1)'],
               ['rgba(111,66,193,0.6)', 'rgba(111,66,193,1)'],
               ['rgba(201,42,120,0.6)', 'rgba(201,42,120,1)']
            ];

            function init() {
               if (typeof Chart === 'undefined') {
                  return;
               }
               var canvas = document.getElementById('psChart');
               if (!canvas) {
                  return;
               }
               if (window.psChart) {
                  try {
                     window.psChart.destroy();
                  } catch (e) {}
                  window.psChart = null;
               }

               var datasets = rawDatasets.map(function(d, i) {
                  var c = palette[i % palette.length];
                  return {
                     label: d.label,
                     data: d.data,
                     qtyNet: d.qtyNet,
                     qtyFree: d.qtyFree,
                     backgroundColor: c[0],
                     borderColor: c[1],
                     borderWidth: 1,
                     yAxisID: 'y'
                  };
               });

               var qtyAboveBars = {
                  id: 'qtyAboveBars',
                  afterDatasetsDraw: function(chart) {
                     var ctx = chart.ctx;
                     ctx.save();
                     ctx.font = '600 11px system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
                     ctx.textAlign = 'center';
                     ctx.textBaseline = 'bottom';
                     chart.data.datasets.forEach(function(ds, di) {
                        var meta = chart.getDatasetMeta(di);
                        if (meta.hidden) {
                           return;
                        }
                        meta.data.forEach(function(bar, i) {
                           var net = ds.qtyNet ? ds.qtyNet[i] : 0;
                           var free = ds.qtyFree ? ds.qtyFree[i] : 0;
                           var hasNet = Number(net) > 0;
                           var hasFree = Number(free) > 0;
                           if (hasNet) {
                              ctx.fillStyle = 'rgba(4,135,30,1)';
                              ctx.fillText(String(net), bar.x, bar.y - 4);
                           }
                           if (hasFree) {
                              ctx.fillStyle = 'rgba(220,53,69,1)';
                              ctx.fillText(String(free), bar.x, hasNet ? (bar.y - 18) : (bar.y - 4));
                           }
                        });
                     });
                     ctx.restore();
                  }
               };

               window.psChart = new Chart(canvas.getContext('2d'), {
                  type: 'bar',
                  backgroundColor: '#ffffff',
                  plugins: [qtyAboveBars],
                  data: {
                     labels: labels,
                     datasets: datasets
                  },
                  options: {
                     responsive: true,
                     maintainAspectRatio: false,
                     interaction: {
                        mode: 'index',
                        intersect: false
                     },
                     plugins: {
                        legend: {
                           position: 'top'
                        },
                        tooltip: {
                           callbacks: {
                              label: function(ctx) {
                                 return ctx.dataset.label + ': Rp ' + Math.round(ctx.parsed.y).toLocaleString('id-ID');
                              }
                           }
                        }
                     },
                     scales: {
                        y: {
                           beginAtZero: true,
                           position: 'left',
                           ticks: {
                              callback: function(v) {
                                 return 'Rp ' + v.toLocaleString('id-ID');
                              }
                           }
                        }
                     }
                  }
               });
            }

            function ensureChart(cb) {
               if (typeof Chart !== 'undefined') {
                  cb();
                  return;
               }
               var existing = document.getElementById('psChartScript');
               if (existing) {
                  existing.addEventListener('load', cb);
                  return;
               }
               var s = document.createElement('script');
               s.id = 'psChartScript';
               s.src = '<?= PV::ASSETS_URL ?>js/cdn.jsdelivr.net_npm_chart.js';
               s.onload = cb;
               document.head.appendChild(s);
            }

            window.psChartDownload = function() {
               var canvas = document.getElementById('psChart');
               if (!canvas || typeof window.psChart === 'undefined' || !window.psChart) {
                  alert('Grafik belum siap, coba lagi sebentar.');
                  return;
               }

               var ratio = canvas.width / (canvas.clientWidth || canvas.width);
               var pad = Math.round(24 * ratio);
               var lh = Math.round(17 * ratio);
               var legendH = lh * 2;
               var tmp = document.createElement('canvas');
               tmp.width = canvas.width + (pad * 2);
               tmp.height = canvas.height + pad + legendH + pad;
               var ctx = tmp.getContext('2d');
               ctx.fillStyle = '#ffffff';
               ctx.fillRect(0, 0, tmp.width, tmp.height);

               ctx.font = '600 ' + Math.round(12 * ratio) + 'px system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';
               ctx.textBaseline = 'middle';
               var lx = pad;

               function legendLine(color, text, ly) {
                  ctx.fillStyle = color;
                  ctx.fillText('●', lx, ly);
                  var w = ctx.measureText('●').width;
                  ctx.fillStyle = '#333333';
                  ctx.fillText(text, lx + w + Math.round(6 * ratio), ly);
               }
               legendLine('#04871e', 'Angka hijau = qty berbayar (bersih) per toko', pad + lh * 0.5);
               legendLine('#dc3545', 'Angka merah = qty gratis (harga 0 / extra diskon)', pad + lh * 1.5);

               ctx.drawImage(canvas, pad, pad + legendH);

               var url = tmp.toDataURL('image/png');
               var a = document.createElement('a');
               a.href = url;
               a.download = <?= json_encode($chartFilename) ?>;
               document.body.appendChild(a);
               a.click();
               document.body.removeChild(a);
            };

            ensureChart(init);
         })();
      </script>
   <?php } ?>
<?php } ?>
