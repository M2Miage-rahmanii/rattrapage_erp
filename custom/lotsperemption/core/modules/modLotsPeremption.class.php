<?php

require_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

class modLotsPeremption extends DolibarrModules
{
    public function __construct($db)
    {
        global $conf, $langs;

        $this->db = $db;
        $this->numero = 500001;
        $this->rights_class = 'lotsperemption';
        $this->family = 'products';
        $this->module_position = '90';
        $this->name = preg_replace('/^mod/i', '', get_class($this));
        $this->description = "Alerte peremption des lots par entrepot";
        $this->descriptionlong = "Ajoute un onglet sur la fiche entrepot listant les lots dont la date de peremption est proche d'un delai parametrable.";
        $this->editor_name = 'Imen Rahmani';
        $this->version = '1.0.0';
        $this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
        $this->picto = 'stock';

        $this->module_parts = array();
        $this->dirs = array();

        $this->config_page_url = array();
        $this->hidden = false;
        $this->depends = array('modProduct', 'modStock');
        $this->requiredby = array();
        $this->conflictwith = array();
        $this->langfiles = array('lotsperemption@lotsperemption');
        $this->phpmin = array(7, 4);
        $this->need_dolibarr_version = array(19, 0);

        $this->const = array();

        $this->tabs = array();
        $this->tabs[] = 'stock:+expiry_lots:LotsPeremptionTab:lotsperemption@lotsperemption:1:/custom/lotsperemption/tabs/entrepot_expiry.php?id=__ID__';

        $this->rights = array();
        $this->menu = array();
    }

    public function init($options = '')
    {
        $sql = array();
        return $this->_init($sql, $options);
    }

    public function remove($options = '')
    {
        $sql = array();
        return $this->_remove($sql, $options);
    }
}
