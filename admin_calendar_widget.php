<?php
// Calendar data for admin sidebar
function getMonthCalendar($year, $month) {
    $first_day = strtotime("$year-$month-01");
    $days_in_month = date('t', $first_day);
    $start_day = date('w', $first_day);
    
    $calendar = [];
    $day = 1;
    
    for ($i = 0; $i < 6; $i++) {
        $week = [];
        for ($j = 0; $j < 7; $j++) {
            if ($i === 0 && $j < $start_day) {
                $week[] = ['day' => '', 'guests' => 0];
            } elseif ($day > $days_in_month) {
                $week[] = ['day' => '', 'guests' => 0];
            } else {
                $date = "$year-$month-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                $week[] = ['day' => $day, 'date' => $date];
                $day++;
            }
        }
        $calendar[] = $week;
    }
    
    return $calendar;
}

// Get guest count for each day (requires DB connection)
function getGuestCountByDate($pdo, $date) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT customer_id) as guest_count
            FROM reservations
            WHERE reservation_status IN ('Approved', 'Checked-in')
            AND check_in <= ?
            AND check_out > ?
        ");
        $stmt->execute([$date, $date]);
        $result = $stmt->fetch();
        return $result['guest_count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}
?>

<div class="sidebar-calendar mt-4 p-3 bg-opacity-10 rounded-2" style="background-color: rgba(0, 212, 255, 0.05);">
    <h6 class="fw-bold mb-3 text-white">
        <i class="fas fa-calendar me-2"></i> Guest Calendar
    </h6>
    
    <div class="calendar-wrapper">
        <style>
            .calendar-mini {
                width: 100%;
                color: white;
                font-size: 0.75rem;
            }

            .calendar-header {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 2px;
                margin-bottom: 8px;
            }

            .calendar-day-header {
                text-align: center;
                font-weight: 600;
                padding: 5px;
                background: rgba(0, 212, 255, 0.2);
                border-radius: 5px;
            }

            .calendar-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 2px;
            }

            .calendar-date {
                aspect-ratio: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                background: rgba(255, 255, 255, 0.05);
                border-radius: 5px;
                padding: 2px;
                cursor: pointer;
                transition: all 0.2s;
                border: 1px solid transparent;
                font-weight: 500;
            }

            .calendar-date:hover {
                background: rgba(0, 212, 255, 0.3);
                border-color: #00d4ff;
            }

            .calendar-date.today {
                background: linear-gradient(135deg, #00d4ff, #00a8e8);
                border-color: #00d4ff;
                box-shadow: 0 0 10px rgba(0, 212, 255, 0.5);
            }

            .calendar-date.has-guests {
                background: rgba(255, 193, 7, 0.2);
                border-color: #ffc107;
            }

            .calendar-guest-badge {
                font-size: 0.65rem;
                background: rgba(255, 193, 7, 0.8);
                color: #333;
                padding: 1px 3px;
                border-radius: 3px;
                font-weight: 700;
                min-width: 18px;
            }

            .calendar-legend {
                display: flex;
                gap: 8px;
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                font-size: 0.7rem;
                flex-wrap: wrap;
            }

            .legend-item {
                display: flex;
                align-items: center;
                gap: 4px;
            }

            .legend-color {
                width: 12px;
                height: 12px;
                border-radius: 3px;
            }
        </style>

        <?php
        $current_month = date('m');
        $current_year = date('Y');
        $calendar = getMonthCalendar($current_year, $current_month);
        ?>

        <div class="calendar-mini">
            <div style="text-align: center; margin-bottom: 8px; font-weight: 600; font-size: 0.85rem;">
                <?= date('F Y') ?>
            </div>

            <div class="calendar-header">
                <div class="calendar-day-header">Sun</div>
                <div class="calendar-day-header">Mon</div>
                <div class="calendar-day-header">Tue</div>
                <div class="calendar-day-header">Wed</div>
                <div class="calendar-day-header">Thu</div>
                <div class="calendar-day-header">Fri</div>
                <div class="calendar-day-header">Sat</div>
            </div>

            <div class="calendar-grid">
                <?php
                foreach ($calendar as $week) {
                    foreach ($week as $date_info) {
                        if (empty($date_info['day'])) {
                            echo '<div class="calendar-date"></div>';
                        } else {
                            $date = $date_info['date'];
                            $guest_count = getGuestCountByDate($pdo, $date);
                            $is_today = $date === date('Y-m-d');
                            $class = $is_today ? 'today' : '';
                            $class .= $guest_count > 0 ? ' has-guests' : '';
                            
                            echo '<div class="calendar-date ' . trim($class) . '" title="' . date('M d, Y', strtotime($date)) . ': ' . $guest_count . ' guest' . ($guest_count !== 1 ? 's' : '') . '">';
                            echo '<span>' . $date_info['day'] . '</span>';
                            if ($guest_count > 0) {
                                echo '<span class="calendar-guest-badge">' . $guest_count . '</span>';
                            }
                            echo '</div>';
                        }
                    }
                }
                ?>
            </div>

            <div class="calendar-legend">
                <div class="legend-item">
                    <div class="legend-color" style="background: linear-gradient(135deg, #00d4ff, #00a8e8);"></div>
                    <span>Today</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color" style="background: rgba(255, 193, 7, 0.2); border: 1px solid #ffc107;"></div>
                    <span>Guests</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(255, 255, 255, 0.1);">
        <?php
        try {
            // Today's occupancy
            $stmt = $pdo->query("
                SELECT 
                    COUNT(DISTINCT room_id) as occupied,
                    (SELECT COUNT(*) FROM accommodations) as total
                FROM reservations
                WHERE reservation_status IN ('Approved', 'Checked-in')
                AND check_in <= CURDATE()
                AND check_out > CURDATE()
            ");
            $occupancy = $stmt->fetch();
            $percentage = round(($occupancy['occupied'] / $occupancy['total']) * 100, 0);
        ?>
        
        <div class="mb-2">
            <small class="d-block text-white-50 mb-1">Today's Occupancy</small>
            <div class="progress" style="height: 20px; background: rgba(255,255,255,0.1); border-radius: 10px; overflow: hidden;">
                <div class="progress-bar" style="width: <?= $percentage ?>%; background: linear-gradient(90deg, #00d4ff, #00a8e8); font-size: 0.75rem; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">
                    <?= $percentage ?>%
                </div>
            </div>
            <small class="text-white-50 d-block mt-1"><?= $occupancy['occupied'] ?>/<?= $occupancy['total'] ?> rooms</small>
        </div>

        <?php
        } catch (Exception $e) {}
        
        // Check-ins today
        try {
            $stmt = $pdo->query("
                SELECT COUNT(*) as checkins 
                FROM reservations 
                WHERE check_in = CURDATE() 
                AND reservation_status = 'Approved'
            ");
            $checkins = $stmt->fetch();
        ?>
        
        <div class="mb-2">
            <small class="text-white-50 d-block"><i class="fas fa-sign-in-alt me-1 text-success"></i> Check-ins Today</small>
            <h5 class="text-warning fw-bold mb-0"><?= $checkins['checkins'] ?? 0 ?></h5>
        </div>

        <?php
        } catch (Exception $e) {}
        
        // Check-outs today
        try {
            $stmt = $pdo->query("
                SELECT COUNT(*) as checkouts 
                FROM reservations 
                WHERE check_out = CURDATE() 
                AND reservation_status IN ('Approved', 'Checked-in')
            ");
            $checkouts = $stmt->fetch();
        ?>
        
        <div>
            <small class="text-white-50 d-block"><i class="fas fa-sign-out-alt me-1 text-danger"></i> Check-outs Today</small>
            <h5 class="text-danger fw-bold mb-0"><?= $checkouts['checkouts'] ?? 0 ?></h5>
        </div>

        <?php
        } catch (Exception $e) {}
        ?>
    </div>
</div>
