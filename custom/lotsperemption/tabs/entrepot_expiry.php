<?php

$res = 0;
if (!$res && file_exists("../../../main.inc.php")) {
    $res = @include "../../../main.inc.php";
}
if (!$res && file_exists("../../../../main.inc.php")) {
    $res = @include "../../../../main.inc.php";
}
if (!$res) {
    die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/stock.lib.php';

$langs->loadLangs(array('stocks', 'products', 'productbatch', 'lotsperemption@lotsperemption'));

$id = GETPOSTINT('id');

if (empty($user->rights->stock->lire)) {
    accessforbidden();
}

$object = new Entrepot($db);
if ($id > 0) {
    $result = $object->fetch($id);
    if ($result <= 0) {
        accessforbidden();
    }
}

$delay = getDolGlobalInt('LOTSPEREMPTION_DELAY_DAYS', 30);

dol_syslog("lotsperemption/tabs/entrepot_expiry id=".$id." delay=".$delay, LOG_DEBUG);

$sql = "SELECT pb.batch, pl.eatby, pb.qty,";
$sql .= " p.rowid AS product_id, p.ref AS product_ref, p.label AS product_label,";
$sql .= " pl.rowid AS lot_id";
$sql .= " FROM ".MAIN_DB_PREFIX."product_batch AS pb";
$sql .= " INNER JOIN ".MAIN_DB_PREFIX."product_stock AS ps ON ps.rowid = pb.fk_product_stock";
$sql .= " INNER JOIN ".MAIN_DB_PREFIX."product AS p ON p.rowid = ps.fk_product";
$sql .= " INNER JOIN ".MAIN_DB_PREFIX."product_lot AS pl ON pl.fk_product = ps.fk_product AND pl.batch = pb.batch";
$sql .= " WHERE ps.fk_entrepot = ".((int) $id);
$sql .= " AND pb.qty > 0";
$sql .= " AND pl.eatby IS NOT NULL";
$sql .= " AND pl.eatby <= DATE_ADD(NOW(), INTERVAL ".((int) $delay)." DAY)";
$sql .= " ORDER BY pl.eatby ASC";

$resql = $db->query($sql);
$rowCount = $resql ? $db->num_rows($resql) : 0;

dol_syslog("lotsperemption/tabs/entrepot_expiry rows=".$rowCount, LOG_DEBUG);

$title = $langs->trans('LotsPeremptionTab').' - '.$object->ref;

llxHeader('', $title);

$head = stock_prepare_head($object);
print dol_get_fiche_head($head, 'expiry_lots', $langs->trans('Warehouse'), -1, 'stock');

$linkback = '<a href="'.DOL_URL_ROOT.'/product/stock/list.php?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';

$morehtmlref = '<div class="refidno">';
if (!empty($object->lieu)) {
    $morehtmlref .= dol_escape_htmltag($object->lieu);
}
$morehtmlref .= '</div>';

dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

print '<div class="fichecenter"><br></div>';
print dol_get_fiche_end();

print '<style>';
print '.lotsperemption-expired td { background-color: #ffd6d6 !important; }';
print '.lotsperemption-warning td { background-color: #ffe8cc !important; }';
print '.lotsperemption-badge-sticker { background-color: #f39c12; color: #fff; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; }';
print '.lotsperemption-badge-expired { background-color: #c0392b; color: #fff; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; }';
print '.lotsperemption-badge-warning { background-color: #e67e22; color: #fff; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; }';
print '.lotsperemption-badge-remove { background-color: #7f0000; color: #fff; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; }';
print '</style>';

print '<div class="info">';
print img_picto('', 'info').' '.$langs->trans('LotsPeremptionDelayLabel', $delay);
print ' &nbsp;-&nbsp; <a href="'.DOL_URL_ROOT.'/admin/const.php">'.$langs->trans('LotsPeremptionEditDelayHint').'</a>';
print '</div><br>';

print '<div class="div-table-responsive">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>'.$langs->trans('Product').'</th>';
print '<th>'.$langs->trans('LotsPeremptionBatch').'</th>';
print '<th class="right">'.$langs->trans('Qty').'</th>';
print '<th class="center">'.$langs->trans('LotsPeremptionDLC').'</th>';
print '<th class="center">'.$langs->trans('LotsPeremptionDaysLeft').'</th>';
print '<th class="center">'.$langs->trans('LotsPeremptionAction').'</th>';
print '</tr>';

if (!$resql) {
    dol_print_error($db);
} elseif ($rowCount == 0) {
    print '<tr class="oddeven"><td colspan="6" class="opacitymedium center">'.$langs->trans('LotsPeremptionNoResult', $delay).'</td></tr>';
} else {
    $today = dol_now();
    $i = 0;
    while ($i < $rowCount) {
        $obj = $db->fetch_object($resql);
        $eatby = $db->jdate($obj->eatby);
        $daysleft = (int) floor(($eatby - $today) / 86400);

        $rowClass = '';
        if ($daysleft < 0) {
            $rowClass = 'lotsperemption-expired';
        } elseif ($daysleft < 7) {
            $rowClass = 'lotsperemption-warning';
        }

        print '<tr class="oddeven '.$rowClass.'">';

        print '<td><a href="'.DOL_URL_ROOT.'/product/card.php?id='.((int) $obj->product_id).'">';
        print dol_escape_htmltag($obj->product_ref);
        print '</a> - '.dol_escape_htmltag($obj->product_label).'</td>';

        print '<td>';
        if (!empty($obj->lot_id)) {
            print '<a href="'.DOL_URL_ROOT.'/product/stock/productlot_card.php?id='.((int) $obj->lot_id).'">';
            print dol_escape_htmltag($obj->batch);
            print '</a>';
        } else {
            print dol_escape_htmltag($obj->batch);
        }
        print '</td>';

        print '<td class="right">'.price2num($obj->qty).'</td>';
        print '<td class="center">'.dol_print_date($eatby, 'day').'</td>';

        print '<td class="center">';
        if ($daysleft < 0) {
            print '<span class="lotsperemption-badge-expired">'.$langs->trans('LotsPeremptionExpired').'</span>';
        } elseif ($daysleft < 7) {
            print '<span class="lotsperemption-badge-warning">'.$daysleft.' '.$langs->trans('Days').'</span>';
        } else {
            print $daysleft.' '.$langs->trans('Days');
        }
        print '</td>';

        print '<td class="center">';
        if ($daysleft < 0) {
            print '<span class="lotsperemption-badge-remove">'.$langs->trans('LotsPeremptionRemoveBadge').'</span>';
        } elseif ($daysleft < 7) {
            print '<span class="lotsperemption-badge-sticker">'.$langs->trans('LotsPeremptionStickerBadge').'</span>';
        }
        print '</td>';

        print '</tr>';
        $i++;
    }
}

print '</table>';
print '</div>';

if ($resql) {
    $db->free($resql);
}

llxFooter();
$db->close();
