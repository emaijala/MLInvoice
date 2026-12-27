<?php
/**
 * Search
 *
 * PHP version 8
 *
 * Copyright (C) Ere Maijala 2022-2024
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 2,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 * @category MLInvoice
 * @package  MLInvoice\Base
 * @author   Ere Maijala <ere@labs.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     http://labs.fi/mlinvoice.eng.php
 */
require_once 'htmlfuncs.php';
require_once 'sqlfuncs.php';
require_once 'sessionfuncs.php';
require_once 'miscfuncs.php';
require_once 'datefuncs.php';
require_once 'form_config.php';

/**
 * Search
 *
 * @category MLInvoice
 * @package  MLInvoice\Base
 * @author   Ere Maijala <ere@labs.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     http://labs.fi/mlinvoice.eng.php
 */
class Search
{
    /**
     * Built-in search id for repeating invoices
     *
     * @var int
     */
    public const SEARCH_REPEATING_INVOICES = -1;

    /**
     * Built-in search id for open invoices
     *
     * @var int
     */
    public const SEARCH_OPEN_INVOICES = -2;

    /**
     * Built-in search id for unpaid invoices
     *
     * @var int
     */
    public const SEARCH_UNPAID_INVOICES = -3;

    /**
     * Built-in search id for open offers
     *
     * @var int
     */
    public const SEARCH_OPEN_OFFERS = -4;

    /**
     * Built-in search id for non-archived invoices
     *
     * @var int
     */
    public const SEARCH_NON_ARCHIVED_INVOICES = -5;

    /**
     * Built-in search id for archived invoices
     *
     * @var int
     */
    public const SEARCH_ARCHIVED_INVOICES = -6;

    /**
     * Built-in search id for non-archived offers
     *
     * @var int
     */
    public const SEARCH_NON_ARCHIVED_OFFERS = -7;

    /**
     * Built-in search id for archived offers
     *
     * @var int
     */
    public const SEARCH_ARCHIVED_OFFERS = -8;

    /**
     * Built-in search id for recurring invoice templates
     *
     * @var int
     */
    public const SEARCH_RECURRING_INVOICE_TEMPLATES = -9;

    /**
     * Built-in search id for recurring invoice templates due for processing
     *
     * @var int
     */
    public const SEARCH_RECURRING_INVOICE_TEMPLATES_DUE = -10;

    /**
     * Display search form
     *
     * @return void
     */
    public function formAction()
    {
        if (!($searchData = $this->getSearchFromRequest())) {
            return;
        }
        $type = $searchData['type'];
        $searchGroups = $searchData['searchGroups'];
        $formConfig = getFormConfig($type, 'ext_search');
        $formConfig['fields'] = $this->processFormConfigFields($formConfig['fields']);
        $listValues = [];
        foreach ($formConfig['fields'] as $field) {
            if (in_array($field['type'], $formConfig['searchFieldTypes'])) {
                $listValues[$field['name']] = str_replace(
                    '<br>', ' ',
                    Translator::translate($field['label'])
                );
            }
            if ('SEARCHLIST' === $field['type']) {
                // We need the name of current selection for search fields for display
                foreach ($searchGroups['groups'] as &$group) {
                    foreach ($group['fields'] as &$groupField) {
                        if ($groupField['value'] && $field['name'] === $groupField['name']) {
                            $groupField['value_text']
                                = getSearchListSelectedValue($field['listquery'], $groupField['value']);
                        }
                    }
                    unset($groupField);
                }
                unset($group);
            }
        }

        ?>

<div role="search">
  <form id="search_form" method="GET">
    <input type="hidden" name="func" value="results">
    <input type="hidden" name="type" value="<?php echo htmlentities($type)?>">
    <div class="row mb-2 p-2 group-operator hidden">
      <div class="col-sm-6">
        <label for="operator" class="form-label"><?php echo Translator::translate('GroupHandlingMethod')?></label>
        <select id="operator" name="s_op" class="form-select">
          <option value="AND"<?php echo 'AND' === $searchGroups['operator'] ? ' selected' : ''?>><?php echo Translator::translate('AllGroups')?></option>
          <option value="OR"<?php echo 'OR' === $searchGroups['operator'] ? ' selected' : ''?>><?php echo Translator::translate('AnyGroup')?></option>
        </select>
      </div>
    </div>
    <div id="search_groups">
      <template id="template_group">
        <div class="card mb-4 group">
          <div class="card-header">
            <div><h2><?php echo Translator::translate('SearchGroup')?></h2></div>
            <div>
              <a href="#" role="button" class="btn btn-outline-primary btn-sm delete-group"
                title="<?php echo Translator::translate('DeleteSearchGroup')?>"
                aria-title="<?php echo Translator::translate('DeleteSearchGroup')?>"
              >
                <i class="icon-minus"></i>
              </a>
            </div>
          </div>
          <div class="card-body">
            <div class="row justify-content-end controls">
              <div class="col-sm-6 field-operator mt-2 mb-4 hidden">
                <select class="form-select operator">
                  <option value="AND" selected><?php echo Translator::translate('AllFieldsMustMatch')?></option>
                  <option value="OR"><?php echo Translator::translate('AnyFieldMustMatch')?></option>
                </select>
              </div>
            </div>
            <div class="fields">
            </div>
            <div class="row justify-content-end controls">
              <div class="col-sm-6 mb-2 mt-4">
                <select class="form-select add-search-field">
                  <option value=""><?php echo Translator::translate('SelectSearchField') ?></option>
                  <?php foreach ($listValues as $field => $name) { ?>
                    <option value="<?php echo htmlspecialchars($field)?>"><?php echo htmlspecialchars($name)?></option>
                  <?php } ?>
                </select>
              </div>
            </div>
            <div class="mb-2">
            </div>
          </div>
        </div>
      </template>
    </div>
    <div class="mb-2 p-2 group-add">
      <a href="#" role="button" class="btn btn-outline-primary" id="add_group">
        <i class="icon-plus"></i><?php echo Translator::translate('AddSearchGroup')?>
      </a>
    </div>
    <div class="mb-2 p-2 search-buttons">
      <a href="#" role="button" class="btn btn-primary form-submit" id="search">
        <?php echo Translator::translate('Search')?>
      </a>
    </div>
  </form>
</div>

<script>
  MLInvoice.Search.initSearchForm(<?php echo json_encode($formConfig); ?>, <?php echo json_encode($searchGroups['groups'])?>);
</script>
        <?php
    }

    /**
     * Display search results
     *
     * @return void
     */
    public function resultsAction()
    {
        if (!($searchData = $this->getSearchFromRequest())) {
            return;
        }
        $type = $searchData['type'];

        $terms = $this->getSearchDescription($type, $searchData['searchGroups'])
            ?: Translator::translate('NoSearchTerms');
        $searchDesc = Translator::translate(
            'ResultsForSearch',
            ['%%description%%' => $terms]
        );
        include_once 'list.php';
        createList($type, $type, "{$type}_results", $searchDesc, $searchData['searchId'], 'invoice' === $type);
    }

    /**
     * Save a search
     *
     * @param string $name         Search name
     * @param array  $searchGroups Search groups
     *
     * @return array [success => (bool), errors => (string)]
     */
    public function saveSearch(string $name, array $searchGroups)
    {
        if ('' === $name) {
            return [
                'success' => false,
                'errors' => Translator::translate('ErrorNoSearchName'),
            ];
        }
        try {
            $query = 'INSERT INTO {prefix}quicksearch(user_id, name, func, whereclause) '
                . 'VALUES (?, ?, ?, ?)';
            $jsonGroups = json_encode($searchGroups);
            dbParamQuery(
                $query,
                [
                    $_SESSION['sesUSERID'],
                    $name,
                    $searchGroups['type'],
                    $jsonGroups
                ]
            );
        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => $e->getMessage()
            ];
        }

        return [
            'success' => true,
            'errors' => '',
        ];
    }

    /**
     * Edit searches
     *
     * @return void
     */
    public function editSearchesAction(): void
    {
        $descriptions = [
          'invoice' => Translator::translate('InvoicesAndOffers'),
          'company' => Translator::translate('Clients'),
        ];
        $type = getPostOrQuery('type', 'invoice');
        $action = getPost('action');
        if ('edit' === $action) {
            $params = [
                'func' => 'search',
                'type' => $type,
                'search_id' => getPost('search'),
            ];
            header('Location: index.php?' . http_build_query($params));
            exit();
        } elseif ('delete' === $action && ($searchId = getPost('search')) > 0) {
            deleteQuickSearch($searchId);
        } elseif ('search' === $action) {
            $params = [
                'func' => 'results',
                'type' => $type,
                'search_id' => getPost('search'),
            ];
            header('Location: index.php?' . http_build_query($params));
            exit();
        } elseif (in_array($action, ['add_start', 'add_default_start'])
            && ($searchId = getPost('search'))
        ) {
            $default = 'add_default_start' === $action;
            $this->setStartPageSearches(
                array_unique(
                    array_merge(
                        $this->getStartPageSearches($default),
                        [$searchId]
                    )
                ),
                $default
            );
        } elseif ('remove_start' === $action) {
            $searchId = intval(getPost('start_page') ?? 0);
            $this->setStartPageSearches(
                array_diff(
                    $this->getStartPageSearches(false),
                    [$searchId]
                )
            );
        } elseif ('remove_default_start' === $action) {
            $searchId = intval(getPost('default_start_page') ?? 0);
            $this->setStartPageSearches(
                array_diff(
                    $this->getStartPageSearches(true),
                    [$searchId]
                ),
                true
            );
        } elseif ('reset_start' === $action) {
            $this->setStartPageSearches([]);
        } elseif ('copy_to_default' === $action) {
            $this->setStartPageSearches($this->getStartPageSearches(false), true);
        } elseif ('copy_to_own' === $action) {
            $this->setStartPageSearches($this->getStartPageSearches(true), false);
        } elseif ('reset_default_start' === $action) {
            $this->setStartPageSearches([], true);
        }
        ?>
<form method="POST">
  <input type="hidden" name="func" value="edit_searches">
  <div class="row edit-searches">
    <div class="col-12">
      <div class="col-12 col-md-3 mb-3">
        <label for="search_type" class="form-label"><?php echo Translator::translate('SavedSearchType')?></label>
        <select id="search_type" name="type" class="form-select" size="2" data-form-submit-on-change>
          <option value="invoice" <?php echo 'invoice' === $type ? 'selected' : ''?>>
            <?php echo Translator::translate('InvoicesAndOffers') ?>
          </option>
          <option value="company" <?php echo 'company' === $type ? 'selected' : ''?>>
            <?php echo Translator::translate('Clients') ?>
          </option>
        </select>
      </div>
    </div>
    <div class="col-12 col-xl-6">
      <div class="mb-1">
        <label for="search" class="form-label"><?php echo Translator::translate('SavedSearches')?></label>
        <select id="search" name="search" class="form-select" size="10">
          <?php foreach (getQuickSearches($type) as $search) { ?>
            <option value="<?php echo htmlentities($search['id'])?>"><?php echo htmlentities($search['name'])?></option>
          <?php } ?>
          <?php if ('invoice' === $type) { ?>
            <option value="">--- <?php echo Translator::translate('PredefinedSearches')?> ---</option>
            <option value="-1"><?php echo Translator::translate('LabelInvoicesWithIntervalDue')?></option>
            <option value="-2"><?php echo Translator::translate('LabelOpenInvoices')?></option>
            <option value="-3"><?php echo Translator::translate('LabelUnpaidInvoices')?></option>
            <option value="-4"><?php echo Translator::translate('LabelUnfinishedOffers')?></option>
          <?php } ?>
        </select>
      </div>
      <div class="mb-3">
        <button type="submit" name="action" value="edit" class="btn btn-secondary">
          <?php echo Translator::translate('Edit') ?>
        </button>
        <button type="submit" name="action" value="delete" class="btn btn-secondary">
          <?php echo Translator::translate('Delete') ?>
        </button>
        <button type="submit" name="action" value="search" class="btn btn-secondary">
          <?php echo Translator::translate('Search') ?>
        </button>
        <button type="submit" name="action" value="add_start" class="btn btn-secondary">
          <?php echo Translator::translate('AddToStartPage') ?>
        </button>
        <button type="submit" name="action" value="add_default_start" class="btn btn-secondary"<?php echo !sesAdminAccess() ? ' disabled' : ''?>>
          <?php echo Translator::translate('AddToDefaultStartPage') ?>
        </button>
      </div>
    </div>
    <div class="col-12 col-xl-6">
      <div class="mb-1">
        <label for="start_page" class="form-label"><?php echo Translator::translate('OwnStartPage')?></label>
        <select id="start_page" name="start_page" class="form-select" size="10">
          <?php foreach ($this->getStartPageSearches(false) as $i => $id) { ?>
                <?php
                if (!($search = getQuickSearch($id))) {
                    continue;
                }
                if ($typeDesc = $descriptions[$search['func']] ?? '') {
                    $typeDesc = " ($typeDesc)";
                }
                ?>
              <option value="<?php echo htmlentities($id)?>"<?php echo 0 === $i ? ' selected' : ''?>><?php echo htmlentities($search['name'] . $typeDesc)?></option>
          <?php } ?>
        </select>
      </div>
      <div class="mb-3">
        <button type="submit" name="action" value="remove_start" class="btn btn-secondary">
          <?php echo Translator::translate('RemoveFromStartPage') ?>
        </button>
        <button type="submit" name="action" value="copy_to_default" class="btn btn-secondary"<?php echo !sesAdminAccess() ? ' disabled' : ''?>>
          <?php echo Translator::translate('CopyToDefaultStartPage') ?>
        </button>
        <button type="submit" name="action" value="reset_start" class="btn btn-secondary">
          <?php echo Translator::translate('ResetStartPage') ?>
        </button>
      </div>
      <div class="mb-1">
        <label for="default_start_page" class="form-label"><?php echo Translator::translate('DefaultStartPage')?></label>
        <select id="default_start_page" name="default_start_page" class="form-select" size="10">
          <?php foreach ($this->getStartPageSearches(true) as $i => $id) { ?>
                <?php
                if (!($search = getQuickSearch($id))) {
                    continue;
                }
                if ($typeDesc = $descriptions[$search['func']] ?? '') {
                    $typeDesc = " ($typeDesc)";
                }
                ?>
                <option value="<?php echo htmlentities($id)?>"<?php echo 0 === $i ? ' selected' : ''?>><?php echo htmlentities($search['name'] . $typeDesc)?></option>
          <?php } ?>
        </select>
      </div>
      <div class="mb-3">
        <button type="submit" name="action" value="remove_default_start" class="btn btn-secondary"<?php echo !sesAdminAccess() ? ' disabled' : ''?>>
          <?php echo Translator::translate('RemoveFromStartPage') ?>
        </button>
        <button type="submit" name="action" value="copy_to_own" class="btn btn-secondary">
          <?php echo Translator::translate('CopyToOwnStartPage') ?>
        </button>
        <button type="submit" name="action" value="reset_default_start" class="btn btn-secondary"<?php echo !sesAdminAccess() ? ' disabled' : ''?>>
          <?php echo Translator::translate('ResetStartPage') ?>
        </button>
      </div>
    </div>
  </div>
</form>
        <?php
    }

    /**
     * Parse search groups from a request
     *
     * @param array $request Request parameters
     *
     * @return array
     */
    public function getSearchGroups(array $request): array
    {
        $searchGroups = [
            'type' => $request['type'] ?? '',
            'operator' => $request['s_op'] ?? 'AND',
            'groups' => []
        ];

        for ($group = 1; $group < 100; $group++) {
            $groupOperator = $request["s_op$group"] ?? 'AND';
            $searchGroup = [
                'operator' => $groupOperator,
                'fields' => []
            ];
            foreach ($request["s_field$group"] ?? [] as $i => $value) {
                if (!($name = $this->sanitizeFieldName($request["s_type$group"][$i] ?? ''))) {
                    continue;
                }
                $comparison = $request["s_cmp$group"][$i] ?? 'eq';
                $searchGroup['fields'][] = [
                    'name' => $name,
                    'value' => $value,
                    'comparison' => $comparison,
                ];
            }
            if (!$searchGroup['fields']) {
                break;
            }
            $searchGroups['groups'][] = $searchGroup;
        }

        return $searchGroups;
    }

    /**
     * Convert a legacy search query
     *
     * @param string $type  Search type
     * @param string $query Search query
     *
     * @return array
     */
    public function convertLegacySearch(string $type, string $query): array
    {
        $formConfig = getFormConfig($type, 'ext_search');

        $groups = [
          'operator' => 'AND',
          'groups' => []
        ];
        if (!$query) {
            return $groups;
        }

        $boolean = '';
        $fields = [];
        $query = urldecode($query);
        $field = '';
        $term = '';
        while (extractSearchTerm($query, $field, $operator, $term, $nextBool)) {
            if ('tags' === $field) {
                $fields[] = [
                    'name' => 'tags',
                    'value' => $term,
                    'comparison' => 'eq',
                ];
            } else {
                $parts = explode('.', $field, 2);
                if ($parts[0] . '.' === $formConfig['tableAlias'] && isset($parts[1])) {
                    $field = $parts[1];
                }
                $comparisons = [
                    '=' => 'eq',
                    '!=' => 'ne',
                    '<' => 'lt',
                    '<=' => 'lte',
                    '>' => 'gt',
                    '>=' => 'gte',
                    'LIKE' => 'eq',
                    'NOT LIKE' => 'ne',
                ];
                $fields[] = [
                    'name' => $this->sanitizeFieldName($field),
                    'value' => str_replace("%-", "%", $term),
                    'comparison' => $comparisons[$operator] ?? 'eq'
                ];

                if (!$nextBool) {
                    break;
                }
                // If next boolean is different from current, add current fields
                // and start adding a new group:
                if ($boolean && $nextBool !== $boolean) {
                    $groups['groups'][] = [
                        'operator' => trim($boolean ?: 'AND'),
                        'fields' => $fields
                    ];
                    $fields = [];
                }

                $boolean = $nextBool;
            }
        }
        if ($fields) {
            $groups['groups'][] = [
                'operator' => trim($boolean ?: 'AND'),
                'fields' => $fields
            ];
        }

        return $groups;
    }

    /**
     * Get searches active on the start page
     *
     * @param mixed $default True to get the default set for all users, false to get
     *                       only the user-specific set, null to get user-specific
     *                       or default if no user-specific set exists.
     *
     * @return array
     */
    public function getStartPageSearches($default = null): array
    {
        if (null === $default) {
            $searches = getSetting('startPageSearches' . $_SESSION['sesUSERID'])
                ?: getSetting('startPageSearches');
        } elseif (false === $default) {
            $searches = getSetting('startPageSearches' . $_SESSION['sesUSERID']);
            if (!$searches) {
                return [];
            }
        } else {
            $searches = getSetting('startPageSearches');
        }
        return '' === $searches
            ? [
                static::SEARCH_REPEATING_INVOICES,
                static::SEARCH_OPEN_INVOICES,
                static::SEARCH_UNPAID_INVOICES,
                static::SEARCH_OPEN_OFFERS,
            ] : array_filter(explode(',', $searches));
    }

    /**
     * Set searches active on the start page
     *
     * @param array $searches Searches
     * @param bool  $default  Whether to set the default set for all users
     *
     * @return void
     */
    protected function setStartPageSearches(array $searches, bool $default = false): void
    {
        $key = 'startPageSearches';
        if (!$default) {
            $key .= $_SESSION['sesUSERID'];
        } elseif (!sesAdminAccess()) {
            return;
        }
        setSetting($key, implode(',', $searches));
    }

    /**
     * Get search data from request params
     *
     * @return array
     */
    protected function getSearchFromRequest(): array
    {
        $result = [];
        if ($searchId = getQuery('search_id')) {
            $result = $this->getSavedSearch(intval($searchId));
        }
        $type = getQuery('type');
        $searchGroups = $this->getSearchGroups($_GET);
        if ((null === $type || $type === ($result['type'] ?? null))
            && $searchGroups['operator'] === $result['searchGroups']['operator'] ?? null
        ) {
            // Merge saved search with other url params and return it:
            $result['searchGroups']['groups'] = array_merge(
                $result['searchGroups']['groups'],
                $searchGroups['groups']
            );
            return $result;
        }
        return $type ? compact('type', 'searchGroups', 'searchId') : [];
    }

    /**
     * Get a saved search
     *
     * @param int $searchId Search ID
     *
     * @return array
     */
    protected function getSavedSearch(int $searchId): array
    {
        if (!($search = getQuickSearch($searchId))) {
            return [];
        }
        $type = $search['func'];
        if ('companies' === $type) {
            $type = 'company';
        } elseif (substr($type, -1) === 's') {
            $type = substr($type, 0, -1);
        }
        if (strncmp($search['whereclause'], '{', 1) === 0) {
            $searchGroups = json_decode($search['whereclause'], true);
        } else {
            $searchGroups = $this->convertLegacySearch($type, $search['whereclause']);
        }

        return compact('type', 'searchGroups', 'searchId');
    }

    /**
     * Get a description string for search terms
     *
     * @param string $type         Search type
     * @param array  $searchGroups Search groups
     *
     * @return string
     */
    protected function getSearchDescription(string $type, array $searchGroups)
    {
        if (!($formConfig = getFormConfig($type, 'ext_search'))) {
            return '';
        }
        $operator = $searchGroups['operator'];
        $groups = [];
        foreach ($searchGroups['groups'] as $group) {
            $groupOperator = $group['operator'];
            $expressions = [];
            foreach ($group['fields'] as $field) {
                $type = $field['name'];
                $fieldConfig = $formConfig['fields'][$type] ?? [];
                if ('tags' === $type) {
                    $type = 'Tags';
                } elseif ('template_invoice_id' === $type) {
                    $type = 'RecurringInvoiceTemplate';
                } else {
                    $type = $fieldConfig['label'] ?? null;
                    if (!$type) {
                        continue;
                    }
                }

                $value = $field['value'];
                switch ($fieldConfig['type'] ?? null) {
                case 'TEXT':
                case 'INT':
                case 'AREA':
                    $value = "'$value'";
                    break;
                case 'INTDATE':
                    $value = dateConvDBDate2Date(dateConvYmd2DBDate($value ?: date('Y-m-d')));
                    break;
                case 'SEARCHLIST':
                    $value = "'" . trim(getSearchListSelectedValue($fieldConfig['listquery'], $value)) . "'";
                    break;
                case 'SELECT':
                    $value = "'" . Translator::translate($fieldConfig['options'][$value] ?? '??') . "'";
                    break;
                case 'LIST':
                    if (is_string($fieldConfig['listquery'])) {
                        $values = [];
                        $res = dbQueryCheck($fieldConfig['listquery']);
                        while ($row = mysqli_fetch_row($res)) {
                            $values[$row[0]] = $row[1];
                        }
                        $value = Translator::translate($values[$value] ?? '??');
                    } else {
                        $value = Translator::translate($fieldConfig['listquery'][$value] ?? '??');
                    }
                    $value = "'$value'";
                    break;
                case 'CHECK':
                    $value = Translator::translate($value ? 'Selected' : 'Unselected');
                    break;
                }

                $joins = [
                    'eq' => '=',
                    'ne' => '!=',
                    'lt' => '<',
                    'lte' => '<=',
                    'gt' => '>',
                    'gte' => '>='
                ];
                $expressions[] = '<span class="search-type">'
                    . Translator::translate($type)
                    . '</span> <span class="search-comparison">'
                    . ($joins[$field['comparison']] ?? '=')
                    . '</span> <span class="search-value">'
                    . htmlspecialchars($value)
                    . '</span>';
            }
            $groups[] = implode(
                ' <span class="search-join">' . Translator::translate('Search' . $groupOperator) . '</span> ',
                $expressions
            );
        }
        if (count($groups) > 1) {
            $groups = array_map(
                function ($s) {
                    return "($s)";
                },
                $groups
            );
        }
        return implode(
            ' <span class="search-join-groups">' . Translator::translate('Search' . $operator) . '</span> ',
            $groups
        );
    }

    /**
     * Pre-process form config fields
     *
     * @param array $fields Form fields
     *
     * @return array
     */
    protected function processFormConfigFields($fields)
    {
        return array_map(
            function ($field) {
                if (isset($field['label'])) {
                    $field['label'] = str_replace('<br>', ' ', Translator::translate($field['label']));
                }
                if ('LIST' === $field['type']) {
                    if (is_string($field['listquery'])) {
                        $values = [];
                        $res = dbQueryCheck($field['listquery']);
                        while ($row = mysqli_fetch_row($res)) {
                            $values[$row[0]] = $row[1];
                        }
                        $field['options'] = $values;
                    } else {
                        $field['options'] = $field['listquery'];
                    }
                    $field['options'] = array_map(
                        function ($s) {
                            return Translator::translate($s ?? '');
                        },
                        $field['options']
                    );
                }

                return $field;
            },
            $fields
        );
    }

    /**
     * Sanitize a field name for safe SQL.
     *
     * @param string $name Field name
     *
     * @return string
     */
    protected function sanitizeFieldName(string $name): string
    {
        return preg_match('/^\w+(\.\w+)?$/', $name) ? $name : '';
    }
}
