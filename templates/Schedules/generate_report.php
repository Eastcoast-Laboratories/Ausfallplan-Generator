<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Schedule $schedule
 * @var array $days
 * @var array $waitlist
 * @var array $alwaysAtEnd
 * @var int $daysCount
 * @var array $childStats
 */
// Variables are passed directly from controller

$dayMinHeight = $schedule->show_only_first_waitlist_child ? "0" : "180px";
$sidebarMinHeight = "180px";

$this->assign('title', __('FairNestPlan') . ' - ' . h($schedule->title));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= h($schedule->title) ?> - <?= __('FairNestPlan') ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            padding: 20px;
            background: white;
            line-height: 1;
        }

        .header {
            text-align: center;
            margin-top: -30px;
            font-size: 16px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header img {
            height: 40px;
            margin-bottom: 10px;
        }

        .container {
            display: flex;
            gap: 20px;
        }

        .days-grid {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }

        .day-box {
            border: 2px solid #000;
            padding: 6px;
            min-height: <?= $dayMinHeight ?>;
            display: flex;
            flex-direction: column;
        }

        .day-box.first-waitlist-only {
            align-self: start;
        }

        .day-box.first-waitlist-only .firstOnWaitlist-child {
            font-size: 20px;
        }

        .day-title {
            font-weight: bold;
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid #000;
            font-size: 12px;
        }

        .children-list {
            list-style: none;
            flex: 1;
            margin-bottom: -4px;
        }

        .child-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5px 0;
            line-height: 0.3;
        }

        .child-name {
            flex: 1;
        }

        .child-weight {
            margin-left: 8px;
            font-weight: bold;
        }

        .day-footer {
            margin-top: auto;
        }

        .day-sum {
            margin-top: 0;
            padding-top: 5px;
            margin-bottom: -15px;
            border-top: 1px solid #ccc;
            font-size: 7px;
            text-align: right;
            color: #666;
        }

        .firstOnWaitlist-child {
            padding-top: 8px;
            border-top: none;
            text-align: left;
            font-size: 10px;
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 10px;
            position: sticky;
            top: 20px;
            align-self: flex-start;
        }

        .waitlist-box, .always-end-box {
            border: 2px solid #000;
            padding: 12px;
            min-height: <?= $sidebarMinHeight ?>;
        }

        .box-title {
            font-weight: bold;
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid #000;
            font-size: 12px;
        }

        .waitlist-item {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            align-items: center;
        }

        .priority-badge {
            background: #e3f2fd;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .total-counting-children {
            margin-top: 8px;
            font-size: 8px;
            color: #999;
            text-align: center;
        }

        .explanation {
            padding: 15px;
            background: #f5f5f5;
            border-radius: 8px;
            font-size: 10px;
            line-height: 1.5;
            border: 2px solid #000;
        }

        /* When explanation is only 1-2 columns, extend it to the right beyond grid */
        .explanation-wide {
            min-width: 150%;
        }

        .explanation p {
            margin-bottom: 0.5rem;
        }

        .flag-icon {
            font-size: 14px;
        }

        .waitlist-header {
           font-weight: bold; padding-bottom: 4px; border-bottom: 1px solid #ccc;
        }

        .waitlist-box .child-name,
        .always-end-box .child-name {
            font-size: 14px;
        }

        .checksums {
            color: #aaa;
            font-size: 7px;
            margin-top:4px; 
        }

        .waitlist-header.checksums {
            margin-top: 2px;
        }

        .schedule-title {
            margin-left: 10px;
            font-size: <?php
                // depending on the length of the schedule title, adjust font size
                $titleLength = strlen($schedule->title);
                $fontSize = 36 - ($titleLength / 3 );
                echo max(12, min(36, $fontSize));
            ?>px;
            font-weight: bold;
            padding-bottom: 4px;
        }
        
        @media print {
            body {
                padding: 10px;
                font-size: 10px; /* 1px smaller than default 11px */
            }
            .no-print {
                display: none;
            }
            .header {
               margin-top: -10px;
            }
            .not-on-print {
                opacity: 0;
                width: 0;
                overflow: hidden;
            }
            
            /* Reduce all font sizes by 1px for print */
            .day-title {
                font-size: 11px; /* was 12px */
            }
            .box-title {
                font-size: 11px; /* was 12px */
            }
            .explanation {
                font-size: 9px; /* was 10px */
            }
            .waitlist-item, .priority-badge {
                font-size: 9px; /* was 10px */
            }
            .firstOnWaitlist-child {
                font-size: 9px; /* was 10px */
            }
            .day-box.first-waitlist-only .firstOnWaitlist-child {
                font-size: 18px;
            }
            .day-sum {
                font-size: 6px; /* was 7px */
            }
            .checksums {
                font-size: 6px; /* was 7px */
            }
            .total-counting-children {
                font-size: 7px; /* was 8px */
            }
            <?php if ($schedule->show_only_first_waitlist_child): ?>
            @page {
                size: portrait;
            }
            .days-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .explanation {
                grid-column: span 2 !important;
            }
            <?php endif; ?>
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <?= $this->Html->link('← ' . __('Back to Schedules'), ['action' => 'index'], ['class' => 'button']) ?>
        <div style="float: right; display: flex; gap: 10px;">
            <?= $this->Html->link('📊 CSV', ['action' => 'export-csv', $schedule->id], ['class' => 'button', 'style' => 'background: #4caf50; color: white;']) ?>
            <?= $this->Html->link('📈 Excel', ['action' => 'export-xls', $schedule->id], ['class' => 'button', 'style' => 'background: #2e7d32; color: white;']) ?>
            <button onclick="window.print()" class="button" style="background: #2196F3; color: white;">
                🖨️ <?= __('Print') ?>
            </button>
        </div>
    </div>

    <div class="header">
        <img src="<?= $this->Url->build('/img/fairnestplan_logo_w.png') ?>" alt="FairNestPlan">
        <div class="schedule-title"><?= h($schedule->title) ?></div>
    </div>

    <div class="container">
        <div class="days-grid">
            <?php 
            // Calculate dynamic min-height based on capacity_per_day (15px per child)
            $capacityPerDay = $schedule->capacity_per_day ?? 9;
            $minHeight = $capacityPerDay * 15;
            
            // Calculate how many columns the explanation should span
            $totalDays = count($days);
            $daysInLastRow = $totalDays % 4; // 0 means full row (4 days)
            if ($schedule->show_only_first_waitlist_child) {
                $explanationColumns = 4;
                $isNarrowExplanation = false;
            } else {
                $explanationColumns = $daysInLastRow === 0 ? 4 : (4 - $daysInLastRow);
                // Only a single-column explanation extends beyond the grid, wider boxes stay inside their grid columns
                $isNarrowExplanation = $explanationColumns === 1;
            }
            ?>
            <?php foreach ($days as $day): ?>
                <div class="day-box<?= $schedule->show_only_first_waitlist_child ? ' first-waitlist-only' : '' ?>">
                    <div class="day-title"><?= h($day['title']) ?></div>
                    <?php if (!$schedule->show_only_first_waitlist_child): ?>
                        <ul class="children-list">
                            <?php foreach ($day['children'] as $childData): ?>
                                <li class="child-item">
                                    <span class="child-name"
                                        data-encrypted="<?= h($childData['child']->name_encrypted ?? '') ?>"
                                        data-iv="<?= h($childData['child']->name_iv ?? '') ?>"
                                        data-tag="<?= h($childData['child']->name_tag ?? '') ?>"><?= h($childData['child']->name) ?></span>
                                    <span class="child-weight"><?= $childData['is_integrative'] ? '2' : '1' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <div class="day-footer">
                        <?php if (!$schedule->show_only_first_waitlist_child): ?>
                            <div class="day-sum">
                                <?= h($day['countingChildrenSum']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($day['firstOnWaitlistChild']): ?>
                            <div class="firstOnWaitlist-child">
                                <span class="flag-icon">⬇️</span>
                                <?php if (!empty($day['firstOnWaitlistChild']['sibling_group_label'])): ?>
                                    <span><?= h($day['firstOnWaitlistChild']['sibling_group_label']) ?></span>
                                <?php else: ?>
                                    <span class="child-name"
                                        data-encrypted="<?= h($day['firstOnWaitlistChild']['child']->name_encrypted ?? '') ?>"
                                        data-iv="<?= h($day['firstOnWaitlistChild']['child']->name_iv ?? '') ?>"
                                        data-tag="<?= h($day['firstOnWaitlistChild']['child']->name_tag ?? '') ?>"><?= h($day['firstOnWaitlistChild']['child']->name) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($day['debugLog'])): ?>
                        <div style="margin-top: 8px; padding: 4px; background: #fffacd; border: 1px solid #ffd700; font-size: 8px; font-family: monospace;">
                            <?php foreach ($day['debugLog'] as $logLine): ?>
                                <?= h($logLine) ?><br>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <!-- Explanation box - fills remaining columns in last row -->
            <div class="explanation<?= $isNarrowExplanation ? ' explanation-wide' : '' ?>" style="grid-column: span <?= $explanationColumns ?>;">
                <p>
                    <?= __('If places become available due to illness, appointments, etc., parents can fill them via a chatgroup. Work through the waitlist from top to bottom, starting with the child at the bottom of the current day. When you reach the end, start again at the top. Important: The maximum number of counting children of {0} must not be exceeded – integrative children count double. If only one spot becomes available but the next child on the list requires two spots, the child after that moves up temporarily. If additional spots become available later, the order will be adjusted accordingly.', $schedule->capacity_per_day ?? 9) ?>
                    <?php
                    $hasSiblingGroups = false;
                    foreach ($waitlistDisplay ?? [] as $waitlistEntry) {
                        if (!empty($waitlistEntry['sibling_group_id'])) {
                            $hasSiblingGroups = true;
                            break;
                        }
                    }
                    ?>
                    <?php if ($hasSiblingGroups): ?>
                        <div style="background: #fff9c4; border-left: 3px solid #ffc107; border-radius: 3px; padding: 3px 0 3px 4px; margin: 6px 0;">
                            <?= __('If one of the pair children would be the last in line on a day, the parents must agree which of the two will come.') ?>
                        </div>
                    <?php endif; ?>
                    <br><br><?= __('Created with') ?> <span style="text-decoration: underline;">www.fairnestplan.z11.de</span>
                </p>
            </div>
        </div>

        <div class="sidebar">
            <div class="waitlist-box">
                <div class="box-title">⬇️ <?= __('Waitlist') ?></div>
                <div style="display: grid; grid-template-columns: 1fr auto auto auto; gap: 4px; font-size: 10px;">
                    <div class="waitlist-header">Name</div>
                    <div class="waitlist-header" style="text-align: center;">Z</div>
                    <div class="waitlist-header not-on-print checksums" style="text-align: center;">D</div>
                    <div class="waitlist-header not-on-print checksums" style="text-align: center;">⬇️</div>
                    
                    <?php if (!empty($waitlistDisplay)): ?>
                        <?php
                        $renderWaitlistEntry = function(array $entry) use ($childStats): string {
                            $child = $entry['child'];
                            $count = $child->is_integrative ? 2 : 1;
                            $childId = $child->id;
                            $stats = isset($childStats[$childId]) ? $childStats[$childId] : ['daysCount' => 0, 'firstOnWaitlistCount' => 0];

                            ob_start();
                            ?>
                            <div style="padding: 2px 0;">
                                <span class="child-name"
                                    data-encrypted="<?= h($child->name_encrypted ?? '') ?>"
                                    data-iv="<?= h($child->name_iv ?? '') ?>"
                                    data-tag="<?= h($child->name_tag ?? '') ?>"><?= h($child->name) ?></span>
                            </div>
                            <div style="background: #e3f2fd; padding: 2px 6px; border-radius: 3px; font-weight: bold; text-align: center;"><?= h($count) ?></div>
                            <div class="not-on-print checksums" style="text-align: center;"><?= h($stats['daysCount']) ?></div>
                            <div class="not-on-print checksums" style="text-align: center;"><?= h($stats['firstOnWaitlistCount']) ?></div>
                            <?php
                            return ob_get_clean();
                        };

                        $waitlistDisplayUnits = [];
                        foreach ($waitlistDisplay as $entry) {
                            if (!$entry['sibling_group_id']) {
                                $waitlistDisplayUnits[] = ['type' => 'single', 'entry' => $entry];
                            } elseif ($entry['sibling_group_position'] === 1) {
                                $waitlistDisplayUnits[] = ['type' => 'group', 'entries' => [$entry]];
                            } else {
                                $lastUnitIndex = count($waitlistDisplayUnits) - 1;
                                $waitlistDisplayUnits[$lastUnitIndex]['entries'][] = $entry;
                            }
                        }
                        ?>
                        <?php foreach ($waitlistDisplayUnits as $unit): ?>
                            <?php if ($unit['type'] === 'single'): ?>
                                <?= $renderWaitlistEntry($unit['entry']) ?>
                            <?php else: ?>
                                <div style="grid-column: 1 / -1; background: #fff9c4; border-left: 3px solid #ffc107; border-radius: 3px; padding: 3px 0 3px 4px;">
                                    <div style="display: grid; grid-template-columns: 1fr auto auto auto; gap: 4px;">
                                        <?php foreach ($unit['entries'] as $entry): ?>
                                            <?= $renderWaitlistEntry($entry) ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="checksums" style="grid-column: 1 / -1; text-align: center; padding: 2rem;">
                            <?= __('No entries') ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($schedule->custom_text)): ?>
                    <div class="custom-text" style="margin-top: 4px; font-size: 10px; padding: 4px 2px; border-top: 1px solid #ddd;"><?= nl2br(h($schedule->custom_text)) ?></div>
                <?php endif; ?>
            </div>
            <?php if (!empty($alwaysAtEnd)): ?>
            <div class="always-end-box">
                <div class="box-title"><?= __('Always at end') ?></div>
                <div style="display: grid; grid-template-columns: 1fr auto auto auto; gap: 4px; font-size: 10px;">
                    <div class="waitlist-header">Name</div>
                    <div class="waitlist-header" style="text-align: center;">Z</div>

                    <div class="waitlist-header not-on-print checksums" style="text-align: center;">D</div>
                    <div class="waitlist-header not-on-print checksums" style="text-align: center;">⬇️</div>
                    
                    <?php if (!empty($alwaysAtEnd)): ?>
                        <?php foreach ($alwaysAtEnd as $childData): ?>
                            <?php 
                            $childId = $childData['child']->id;
                            $stats = isset($childStats[$childId]) ? $childStats[$childId] : ['daysCount' => 0, 'firstOnWaitlistCount' => 0];
                            ?>
                            <div style="padding: 2px 0;">
                                <span class="child-name"
                                    data-encrypted="<?= h($childData['child']->name_encrypted ?? '') ?>"
                                    data-iv="<?= h($childData['child']->name_iv ?? '') ?>"
                                    data-tag="<?= h($childData['child']->name_tag ?? '') ?>"><?= h($childData['child']->name) ?></span>
                            </div>
                            <div style="background: #e3f2fd; padding: 2px 6px; border-radius: 3px; font-weight: bold; text-align: center;"><?= h($childData['weight']) ?></div>
                            <div style="color: #999; text-align: center;" class="not-on-print checksums"><?= h($stats['daysCount']) ?></div>
                            <div style="color: #999; text-align: center;" class="not-on-print checksums"><?= h($stats['firstOnWaitlistCount']) ?></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; color: #666; text-align: center; padding: 2rem;">
                            <?= __('None') ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php
            // Calculate total counting children (ALL children, not just in waitlist)
            $totalCountingChildren = 0;
            
            // Count from waitlist
            if (!empty($waitlist)) {
                foreach ($waitlist as $child) {
                    $totalCountingChildren += $child->is_integrative ? 2 : 1;
                }
            }
            
            // Count from "always at end"
            if (!empty($alwaysAtEnd)) {
                foreach ($alwaysAtEnd as $childData) {
                    $totalCountingChildren += $childData['child']->is_integrative ? 2 : 1;
                }
            }
            ?>
            <div class="total-counting-children not-on-print" style="text-align: right;">
                <?= __('Counting sum of all children') ?>: <?= h($totalCountingChildren) ?>
            </div>
        </div>
    </div>
    
    <!-- Encryption Warning (if password missing) -->
    <div id="encryption-warning" class="no-print" style="display: none; position: fixed; top: 20px; right: 20px; background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.2); max-width: 400px; z-index: 10000;">
        <strong>⚠️ <?= __('Encryption Key Missing') ?></strong><br>
        <span id="encryption-warning-message"></span><br>
        <small><?= __('Child names cannot be decrypted without your password.') ?></small><br>
        <div style="margin-top: 10px;">
            <a href="<?= $this->Url->build(['controller' => 'Users', 'action' => 'profile']) ?>" class="button-secondary" style="text-decoration: none; padding: 8px 15px; background: #3498db; color: white; border-radius: 4px; display: inline-block;">
                🔑 <?= __('Go to Settings') ?>
            </a>
        </div>
    </div>
    
    <!-- Encryption Scripts -->
    <script src="<?= $this->Url->build('/js/crypto/orgEncryption.js') ?>"></script>
    <script>
    // IMPORTANT: Set organization ID BEFORE childDecryption.js loads
    // This ensures org IDs are available when decryption starts
    document.addEventListener('DOMContentLoaded', function() {
        const orgId = <?= (int)$schedule->organization_id ?>;
        
        // Add org-id data attribute to all child-name elements
        const childNameElements = document.querySelectorAll('.child-name');
        childNameElements.forEach(el => {
            el.dataset.orgId = orgId;
        });
        
        console.log('[Report] Set organization ID:', orgId, 'for', childNameElements.length, 'child names');
        
        // Trigger decryption manually after setting org IDs
        if (window.ChildDecryption) {
            console.log('[Report] Triggering manual decryption after org IDs set');
            window.ChildDecryption.decryptAll();
        }
    });
    </script>
    <script src="<?= $this->Url->build('/js/childDecryption.js') ?>"></script>
    <script>
    // Continue with password check and status logging
    document.addEventListener('DOMContentLoaded', function() {
        // Check if encryption is enabled for this organization
        const encryptionEnabled = <?= json_encode($schedule->organization->encryption_enabled ?? false) ?>;
        
        if (!encryptionEnabled) {
            console.log('[Report] ℹ️ Encryption disabled for this organization - skipping encryption checks');
            return; // Don't show warnings if encryption is disabled
        }
        
        // Check if password is available
        setTimeout(function() {
            const password = sessionStorage.getItem('_temp_login_password');
            
            if (!password) {
                console.warn('[Report] ⚠️ Password not available in sessionStorage - child names cannot be decrypted');
                
                const warningDiv = document.getElementById('encryption-warning');
                const messageSpan = document.getElementById('encryption-warning-message');
                
                if (warningDiv && messageSpan) {
                    messageSpan.textContent = '<?= __('Password not available for key decryption. Please re-enter your password in settings.') ?>';
                    warningDiv.style.display = 'block';
                }
            } else {
                console.log('[Report] ✅ Password available in sessionStorage');
            }
            
            // Check if decryption succeeded after 2 seconds
            setTimeout(function() {
                const decryptedElements = document.querySelectorAll('.child-name[data-decrypted="true"]');
                const encryptedElements = document.querySelectorAll('.child-name[data-encrypted]');
                
                console.log('[Report] Decryption Status:', {
                    total: encryptedElements.length,
                    decrypted: decryptedElements.length,
                    failed: encryptedElements.length - decryptedElements.length
                });
                
                if (encryptedElements.length > 0 && decryptedElements.length === 0) {
                    console.error('[Report] ❌ No child names were decrypted! Check encryption keys and DEK.');
                    
                    const warningDiv = document.getElementById('encryption-warning');
                    const messageSpan = document.getElementById('encryption-warning-message');
                    
                    if (warningDiv && messageSpan) {
                        messageSpan.textContent = '<?= __('Decryption failed. Please check your encryption keys in settings.') ?>';
                        warningDiv.style.display = 'block';
                    }
                }
            }, 2000);
        }, 500);
    });
    </script>
</body>
</html>
