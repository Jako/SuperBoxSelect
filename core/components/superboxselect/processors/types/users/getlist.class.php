<?php
/**
 * Get list users processor
 *
 * @package superboxselect
 * @subpackage processors
 */

use TreehillStudio\SuperBoxSelect\Processors\ObjectGetListProcessor;

class SuperboxselectUsersGetListProcessor extends ObjectGetListProcessor
{
    public $classKey = 'modUser';
    public $defaultSortField = 'username';
    public $defaultSortDirection = 'ASC';

    protected $search = ['username'];

    /**
     * @param xPDOQuery $c
     * @return xPDOQuery
     */
    public function prepareQueryBeforeCount(xPDOQuery $c)
    {
        // Get Properties
        $tvid = $this->getProperty('tvid', 0);
        /** @var modTemplateVar $tv */
        $tv = $this->modx->getObject('modTemplateVar', $tvid);
        if ($tv) {
            $tvProperties = $tv->get('input_properties');
        } elseif ($this->getBooleanProperty('useRequest', false)) {
            $tvProperties = $this->getProperties();
        } else {
            $tvProperties = [];
            $c->where(['id' => 0]);
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'Invalid template variable ID!', '', 'SuperBoxSelect');
        }
        $allowedUsergroups = $this->modx->getOption('allowedUsergroups', $tvProperties, '', true);
        $deniedUsergroups = $this->modx->getOption('deniedUsergroups', $tvProperties, '', true);

        $c->select($this->modx->getSelectColumns($c->getClass(), $c->getAlias(), '', ['id', 'username']));

        $allowedUsergroups = array_filter(array_map('trim', explode(',', $allowedUsergroups)));
        $deniedUsergroups = array_filter(array_map('trim', explode(',', $deniedUsergroups)));

        if (!empty($allowedUsergroups)) {
            $c->leftJoin('modUserGroupMember', 'modUserGroupMember', [
                'modUserGroupMember.member = modUser.id'
            ]);
            $c->leftJoin('modUserGroup', 'modUserGroup', [
                'modUserGroup.id = modUserGroupMember.user_group'
            ]);
            $c->groupby('modUser.id');
            $c->where([
                'modUserGroup.name:IN' => $allowedUsergroups
            ]);
        }
        if (!empty($deniedUsergroups)) {
            // Exclude users that are member of any denied group, even if they are member of other groups too
            $denied = $this->modx->newQuery('modUserGroupMember');
            $denied->innerJoin('modUserGroup', 'DeniedGroup', 'DeniedGroup.id = modUserGroupMember.user_group');
            $denied->select('modUserGroupMember.member');
            $denied->where(['DeniedGroup.name:IN' => array_values($deniedUsergroups)]);
            $denied->prepare();
            $c->where(['modUser.id NOT IN (' . $denied->toSQL() . ')']);
        }

        $c = parent::prepareQueryBeforeCount($c);

        // Exclude original value
        $originalValue = $this->getProperty('originalValue');
        if ($originalValue) {
            $originalValue = array_map('intval', explode('||', $originalValue));
            $c->where([
                'id:NOT IN' => $originalValue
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
        $valuesqry = $this->getProperty('valuesqry');
        if (!empty($valuesqry)) {
            $query = $this->getProperty('query');
            $c->where([
                'id:IN' => array_map('intval', explode('||', $query))
            ]);
        } else {
            $id = $this->getProperty('id');
            if (!empty($id)) {
                $c->where([
                    'id:IN' => array_map('intval', explode('||', $id))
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
     * @param xPDOObject $object
     * @return array
     */
    public function prepareRow(xPDOObject $object)
    {
        $titleTpl = $this->getProperty('userTitleTpl', '@INLINE [[+username]]');
        return [
            'id' => $object->get('id'),
            'title' => $this->superboxselect->getChunk($titleTpl, $object->toArray())
        ];
    }
}

return 'SuperboxselectUsersGetListProcessor';
