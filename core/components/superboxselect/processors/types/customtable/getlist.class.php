<?php
/**
 * Get list resources processor
 *
 * @package superboxselect
 * @subpackage processors
 */

use TreehillStudio\SuperBoxSelect\Processors\ObjectGetListProcessor;

class SuperboxselectCustomTableGetListProcessor extends ObjectGetListProcessor
{
    public $classKey = '';
    public $defaultSortField = 'id';
    public $defaultSortDirection = 'ASC';

    protected $selectedFields;
    protected $valueField;

    /**
     * @param modX $modx A reference to the modX instance
     * @param array $properties An array of properties
     */
    public function __construct(modX &$modx, array $properties = [])
    {
        parent::__construct($modx, $properties);

        // Get Properties
        $tvid = $this->getProperty('tvid', 0);
        /** @var modTemplateVar $tv */
        $tv = $this->modx->getObject('modTemplateVar', $tvid);
        if ($tv) {
            $tvProperties = $tv->get('input_properties');
        } else {
            $tvProperties = [];
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'Invalid template variable ID!', '', 'SuperBoxSelect');
        }

        $packageName = $this->modx->getOption('packageName', $tvProperties, '', true);
        $modelPath = $this->modx->getOption($packageName . '.core_path', null, $this->modx->getOption('core_path') . 'components/' . $packageName . '/') . 'model/';
        $this->modx->addPackage($packageName, $modelPath);

        $this->classKey = $this->modx->getOption('className', $tvProperties, '', true);
        $valueField = $this->modx->getPK($this->classKey);
        // Use the first field of a composite primary key
        $this->valueField = is_array($valueField) ? reset($valueField) : $valueField;
        $this->idField = $this->valueField;
        $selectedFields = trim($this->modx->getOption('selectedFields', $tvProperties, '', true));
        if ($selectedFields) {
            $this->search = array_map('trim', explode(',', $selectedFields));
            $this->selectedFields = array_unique(array_merge([$this->valueField], $this->search));
        }
        $this->defaultSortField = (!empty($this->search)) ? 'BINARY ' . $this->search[0] : $this->valueField;
    }

    /**
     * @param xPDOQuery $c
     * @return xPDOQuery
     */
    public function prepareQueryBeforeCount(xPDOQuery $c)
    {
        $c = parent::prepareQueryBeforeCount($c);

        // Exclude original value
        $originalValue = $this->getProperty('originalValue');
        if ($originalValue) {
            $originalValue = array_map('trim', explode('||', $originalValue));
            $c->where([
                $this->valueField . ':NOT IN' => $originalValue
            ]);
        }

        if ($this->superboxselect->getOption('debug')) {
            $c->prepare();
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, $c->toSQL());
        }
        return $c;
    }

    /**
     * @param xPDOQuery $c
     * @return xPDOQuery
     */
    public function prepareQueryAfterCount(xPDOQuery $c)
    {
        // Select the fields after the count, because the count query resets the selected columns
        if ($this->selectedFields) {
            $c->select($this->modx->getSelectColumns($c->getClass(), $c->getAlias(), '', $this->selectedFields));
        }

        $valuesqry = $this->getProperty('valuesqry');
        if (!empty($valuesqry)) {
            $query = $this->getProperty('query');
            $c->where([
                $this->valueField . ':IN' => array_map('trim', explode('||', $query))
            ]);
        } else {
            $id = $this->getProperty('id');
            if (!empty($id)) {
                $c->where([
                    $this->valueField . ':IN' => array_map('trim', explode('||', $id))
                ]);
            }
        }
        if ($this->getProperty('sortBy')) {
            $c->sortby($this->getProperty('sortBy'), $this->getProperty('sortDir'));
        }
        $c->sortby($this->getProperty('defaultSortField'), $this->getProperty('defaultSortDirection'));
        return $c;
    }

    /**
     * Return the primary key as id, the selected fields and a title (the title field or the first selected field).
     *
     * @param xPDOObject $object
     * @return array
     */
    public function prepareRow(xPDOObject $object)
    {
        $row = [];
        foreach ($this->search as $field) {
            $row[$field] = $object->get($field);
        }
        $row['id'] = $object->get($this->valueField);
        if (!in_array('title', $this->search)) {
            $row['title'] = (!empty($this->search)) ? $row[$this->search[0]] : $row['id'];
        }
        return $row;
    }
}

return 'SuperboxselectCustomTableGetListProcessor';
