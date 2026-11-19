<?php
declare(strict_types=1);

$players = is_array($players ?? null) ? $players : [];
$gameId = (int) ($gameId ?? 0);
?>
<?php if ($players === []): ?>
    <p class="text-danger">No player records found.</p>
<?php else: ?>
    <table class="table table-success table-striped table-bordered datatable paymentTab">
        <thead>
            <tr class="table-info">
                <th scope="col">Sl.</th>
                <th scope="col">Player</th>
                <th scope="col">Date Joined</th>
                <th scope="col">Type</th>
                <th scope="col">Total Amount</th>
                <th scope="col">Due Amount</th>
                <th scope="col">Pay</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($players as $index => $player):
            $userId = (int) ($player['USER_ID'] ?? 0);
            $price = (float) ($player['PRICE'] ?? 0);
            $paid = (float) ($player['PAID_AMOUNT'] ?? 0);
            $due = max($price - $paid, 0);
            $name = htmlspecialchars((string) ($player['NAME'] ?? ''), ENT_QUOTES, 'UTF-8');
            $phone = htmlspecialchars((string) ($player['WHATSAPP_NUMBER'] ?? ''), ENT_QUOTES, 'UTF-8');
            $createdAt = htmlspecialchars((string) ($player['CREATED_AT'] ?? ''), ENT_QUOTES, 'UTF-8');
            $type = htmlspecialchars((string) ($player['TYPE'] ?? ''), ENT_QUOTES, 'UTF-8');
        ?>
            <tr>
                <th scope="row"><?= $index + 1 ?></th>
                <th scope="row"><?= $name ?> <strong>(<?= $phone ?>)</strong></th>
                <td><?= $createdAt ?></td>
                <td><?= $type ?></td>
                <td><?= htmlspecialchars(number_format($price, 2, '.', ''), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(number_format($due, 2, '.', ''), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <?php if ($due > 0): ?>
                        <button class="btn btn-success action-btn-pay"
                                data-id="<?= $userId ?>" data-status="Y"
                                data-game-id="<?= $gameId ?>"
                                data-pay-amount="<?= htmlspecialchars(number_format($due, 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-check"></i> Pay
                        </button>
                    <?php else: ?>
                        <span class="text-success"><i class="fa-solid fa-check-circle"></i> Paid</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
