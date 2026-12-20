(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('databaseExplorer');
        if (!root) return;

        const apiBase = root.dataset.apiBase;
        const tableList = document.getElementById('dbTableList');
        const editorElement = document.getElementById('dbSqlEditor');
        const runButton = document.getElementById('dbRunBtn');
        const exportButton = document.getElementById('dbExportBtn');
        const historyPanel = document.getElementById('dbHistoryPanel');
        const tableSearch = document.getElementById('dbTableSearch');
        const resultSearch = document.getElementById('dbResultSearch');
        const resultSummary = document.getElementById('dbResultSummary');
        const queryResult = document.getElementById('dbQueryResult');
        const queryPagination = document.getElementById('dbQueryPagination');
        const historyList = document.getElementById('dbHistoryList');
        const workspace = root.querySelector('.db-workspace');
        const mainPanel = root.querySelector('.db-main');
        const sidebarResizer = document.getElementById('dbSidebarResizer');
        const resultsResizer = document.getElementById('dbResultsResizer');
        const state = {
            connected: root.dataset.connected === 'true',
            tables: Array.from(tableList.querySelectorAll('[data-table]')).map(function (item) {
                return item.dataset.table;
            }),
            query: null,
            queryPage: 1,
            querySort: { index: -1, direction: 'asc' },
            selectedTable: '',
            browsePage: 1,
            browseSort: { column: '', direction: 'asc' },
            browseSearch: '',
            browseTimer: null,
            browseRequestId: 0
        };

        const editor = window.CodeMirror ? CodeMirror.fromTextArea(editorElement, {
            mode: 'text/x-mysql',
            theme: 'default',
            lineNumbers: true,
            indentUnit: 4,
            smartIndent: true,
            indentWithTabs: false,
            autoCloseBrackets: true,
            lineWrapping: false,
            extraKeys: {
                'Ctrl-Enter': runQuery,
                'Cmd-Enter': runQuery,
                'Ctrl-Space': showSqlHints,
                'Cmd-Space': showSqlHints
            }
        }) : null;

        function readSavedSize(key) {
            try {
                const value = Number(window.localStorage.getItem(key));
                return Number.isFinite(value) && value > 0 ? value : null;
            } catch (error) {
                return null;
            }
        }

        function saveSize(key, value) {
            try {
                window.localStorage.setItem(key, String(Math.round(value)));
            } catch (error) {
                // Resizing continues to work for this page even when storage is unavailable.
            }
        }

        function applySidebarWidth(width, persist) {
            if (window.innerWidth <= 767) return;
            const maxWidth = Math.max(180, Math.min(420, workspace.clientWidth - 360));
            const boundedWidth = Math.max(180, Math.min(maxWidth, width));
            workspace.style.setProperty('--db-sidebar-width', boundedWidth + 'px');
            sidebarResizer.setAttribute('aria-valuemax', String(Math.round(maxWidth)));
            sidebarResizer.setAttribute('aria-valuenow', String(Math.round(boundedWidth)));
            if (persist) saveSize('agri-database-explorer-sidebar-width', boundedWidth);
        }

        function applyEditorHeight(height, persist) {
            const styles = window.getComputedStyle(mainPanel);
            const verticalPadding = parseFloat(styles.paddingTop) + parseFloat(styles.paddingBottom);
            const availableHeight = mainPanel.clientHeight - verticalPadding;
            const maxHeight = Math.max(180, Math.min(700, availableHeight - 188));
            const boundedHeight = Math.max(180, Math.min(maxHeight, height));
            mainPanel.style.setProperty('--db-editor-height', boundedHeight + 'px');
            resultsResizer.setAttribute('aria-valuemax', String(Math.round(maxHeight)));
            resultsResizer.setAttribute('aria-valuenow', String(Math.round(boundedHeight)));
            if (persist) saveSize('agri-database-explorer-editor-height', boundedHeight);
            if (editor) window.requestAnimationFrame(function () { editor.refresh(); });
        }

        function startResizing(handle, onMove, onFinish) {
            handle.addEventListener('pointerdown', function (event) {
                if (event.button !== 0) return;
                event.preventDefault();
                handle.classList.add('dragging');
                root.classList.add(handle === sidebarResizer ? 'db-resizing-sidebar' : 'db-resizing-results');
                handle.setPointerCapture(event.pointerId);
                onMove(event);

                const move = function (moveEvent) {
                    if (moveEvent.pointerId === event.pointerId) onMove(moveEvent);
                };
                const finish = function (finishEvent) {
                    if (finishEvent.pointerId !== event.pointerId) return;
                    handle.classList.remove('dragging');
                    root.classList.remove(handle === sidebarResizer ? 'db-resizing-sidebar' : 'db-resizing-results');
                    handle.removeEventListener('pointermove', move);
                    handle.removeEventListener('pointerup', finish);
                    handle.removeEventListener('pointercancel', finish);
                    onFinish();
                };
                handle.addEventListener('pointermove', move);
                handle.addEventListener('pointerup', finish);
                handle.addEventListener('pointercancel', finish);
            });
        }

        startResizing(sidebarResizer, function (event) {
            applySidebarWidth(event.clientX - workspace.getBoundingClientRect().left, true);
        }, function () {});

        startResizing(resultsResizer, function (event) {
            const mainRect = mainPanel.getBoundingClientRect();
            const styles = window.getComputedStyle(mainPanel);
            const topPadding = parseFloat(styles.paddingTop);
            applyEditorHeight(event.clientY - mainRect.top - topPadding - 4, true);
        }, function () {});

        sidebarResizer.addEventListener('keydown', function (event) {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            event.preventDefault();
            const currentWidth = parseFloat(window.getComputedStyle(workspace).getPropertyValue('--db-sidebar-width')) || 248;
            const step = event.shiftKey ? 40 : 16;
            applySidebarWidth(currentWidth + (event.key === 'ArrowRight' ? step : -step), true);
        });

        resultsResizer.addEventListener('keydown', function (event) {
            if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
            event.preventDefault();
            const currentHeight = parseFloat(window.getComputedStyle(mainPanel).getPropertyValue('--db-editor-height')) || 300;
            const step = event.shiftKey ? 40 : 16;
            applyEditorHeight(currentHeight + (event.key === 'ArrowDown' ? step : -step), true);
        });

        const savedSidebarWidth = readSavedSize('agri-database-explorer-sidebar-width');
        const savedEditorHeight = readSavedSize('agri-database-explorer-editor-height');
        applySidebarWidth(savedSidebarWidth === null ? 248 : savedSidebarWidth, false);
        applyEditorHeight(
            savedEditorHeight === null ? Math.round(window.innerHeight * 0.38) : savedEditorHeight,
            false
        );

        window.addEventListener('resize', function () {
            const currentWidth = parseFloat(window.getComputedStyle(workspace).getPropertyValue('--db-sidebar-width'));
            if (Number.isFinite(currentWidth)) applySidebarWidth(currentWidth, false);
            const currentHeight = parseFloat(window.getComputedStyle(mainPanel).getPropertyValue('--db-editor-height'));
            if (Number.isFinite(currentHeight)) applyEditorHeight(currentHeight, false);
        });

        function sqlValue() {
            return editor ? editor.getValue() : editorElement.value;
        }

        function setSqlValue(value) {
            if (editor) {
                editor.setValue(value);
                editor.focus();
            } else {
                editorElement.value = value;
            }
        }

        function quoteIdentifier(identifier) {
            return '`' + identifier.replace(/`/g, '``') + '`';
        }

        function notify(message, type) {
            if (window.AgriApp && typeof AgriApp.notify === 'function') {
                AgriApp.notify(message, type || 'info');
            } else {
                window.alert(message);
            }
        }

        async function request(url, options) {
            const response = await AgriApp.fetchJson(url, options || {});
            if (!response || response.success !== true) {
                throw new Error(response && response.message ? response.message : 'Không thể tải dữ liệu.');
            }
            return response.data;
        }

        function setActivePane(name) {
            document.querySelectorAll('.db-result-tab').forEach(function (tab) {
                const active = tab.dataset.resultTab === name;
                tab.classList.toggle('active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('.db-result-pane').forEach(function (pane) {
                pane.classList.toggle('active', pane.dataset.resultPane === name);
            });
        }

        function setEditorPosition() {
            if (!editor) return;
            const cursor = editor.getCursor();
            document.getElementById('dbEditorPosition').textContent =
                'Ln ' + (cursor.line + 1) + ', Col ' + (cursor.ch + 1);
        }

        function showSqlHints(cm) {
            if (!window.CodeMirror.showHint) return;
            const cursor = cm.getCursor();
            const token = cm.getTokenAt(cursor);
            const word = token.string.replace(/^[`'"]|[`'"]$/g, '').toLowerCase();
            const options = [
                'SELECT', 'FROM', 'WHERE', 'GROUP BY', 'ORDER BY', 'HAVING', 'LIMIT',
                'OFFSET', 'JOIN', 'LEFT JOIN', 'INNER JOIN', 'ON', 'AS', 'AND', 'OR',
                'COUNT', 'SUM', 'AVG', 'MIN', 'MAX', 'DISTINCT', 'SHOW TABLES',
                'DESCRIBE', 'EXPLAIN'
            ].concat(state.tables);
            const matches = options.filter(function (option) {
                return word === '' || option.toLowerCase().indexOf(word) === 0;
            });
            CodeMirror.showHint(cm, function () {
                return {
                    list: matches,
                    from: CodeMirror.Pos(cursor.line, token.start),
                    to: CodeMirror.Pos(cursor.line, token.end)
                };
            }, { completeSingle: false });
        }

        function renderTable(container, columns, rows, sortable) {
            container.replaceChildren();
            if (!columns.length) {
                const empty = document.createElement('div');
                empty.className = 'db-result-empty';
                empty.textContent = rows.length ? 'Không có cột để hiển thị.' : 'Truy vấn không trả về dòng dữ liệu.';
                container.appendChild(empty);
                return;
            }

            const table = document.createElement('table');
            table.className = 'db-data-table';
            const thead = document.createElement('thead');
            const headerRow = document.createElement('tr');
            columns.forEach(function (column, index) {
                const th = document.createElement('th');
                if (sortable) {
                    const sortButton = document.createElement('button');
                    sortButton.type = 'button';
                    sortButton.textContent = String(column) + (
                        state.querySort.index === index
                            ? (state.querySort.direction === 'asc' ? ' ▲' : ' ▼')
                            : ''
                    );
                    sortButton.addEventListener('click', function () {
                        if (state.querySort.index === index) {
                            state.querySort.direction = state.querySort.direction === 'asc' ? 'desc' : 'asc';
                        } else {
                            state.querySort = { index: index, direction: 'asc' };
                        }
                        renderQueryResults();
                    });
                    th.appendChild(sortButton);
                } else {
                    th.textContent = String(column);
                }
                headerRow.appendChild(th);
            });
            thead.appendChild(headerRow);
            table.appendChild(thead);

            const tbody = document.createElement('tbody');
            rows.forEach(function (row) {
                const tr = document.createElement('tr');
                columns.forEach(function (column, index) {
                    const td = document.createElement('td');
                    const value = Array.isArray(row) ? row[index] : row[column];
                    if (value === null || typeof value === 'undefined') {
                        td.className = 'db-null';
                        td.textContent = 'NULL';
                    } else {
                        const text = typeof value === 'object' ? JSON.stringify(value) : String(value);
                        td.textContent = text;
                        td.title = text;
                    }
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });
            table.appendChild(tbody);
            container.appendChild(table);
        }

        function filteredQueryRows() {
            if (!state.query) return [];
            let rows = state.query.rows.slice();
            const search = resultSearch.value.trim().toLocaleLowerCase();
            if (search) {
                rows = rows.filter(function (row) {
                    return state.query.columns.some(function (column, index) {
                        const value = Array.isArray(row) ? row[index] : row[column];
                        return String(value === null ? '' : value).toLocaleLowerCase().includes(search);
                    });
                });
            }
            if (state.querySort.index >= 0) {
                const column = state.query.columns[state.querySort.index];
                const direction = state.querySort.direction === 'asc' ? 1 : -1;
                rows.sort(function (a, b) {
                    const left = Array.isArray(a) ? a[state.querySort.index] : a[column];
                    const right = Array.isArray(b) ? b[state.querySort.index] : b[column];
                    if (left === null || typeof left === 'undefined') return -direction;
                    if (right === null || typeof right === 'undefined') return direction;
                    const leftNumber = Number(left);
                    const rightNumber = Number(right);
                    if (String(left).trim() !== '' && String(right).trim() !== '' &&
                        Number.isFinite(leftNumber) && Number.isFinite(rightNumber)) {
                        return (leftNumber - rightNumber) * direction;
                    }
                    return String(left).localeCompare(String(right), 'vi', { numeric: true }) * direction;
                });
            }
            return rows;
        }

        function renderQueryResults() {
            if (!state.query) return;
            const rows = filteredQueryRows();
            const pageSize = 50;
            const pageCount = Math.max(1, Math.ceil(rows.length / pageSize));
            state.queryPage = Math.min(state.queryPage, pageCount);
            const start = (state.queryPage - 1) * pageSize;
            renderTable(queryResult, state.query.columns, rows.slice(start, start + pageSize), true);

            queryPagination.replaceChildren();
            const pageLabel = document.createElement('span');
            pageLabel.textContent = rows.length
                ? (start + 1) + '–' + Math.min(start + pageSize, rows.length) + ' / ' + rows.length
                : '0 dòng';
            queryPagination.appendChild(pageLabel);
            if (pageCount > 1) {
                appendPageButton(queryPagination, '‹', state.queryPage > 1, function () {
                    state.queryPage--;
                    renderQueryResults();
                });
                appendPageButton(queryPagination, '›', state.queryPage < pageCount, function () {
                    state.queryPage++;
                    renderQueryResults();
                });
            }
        }

        function appendPageButton(container, label, enabled, onClick) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.disabled = !enabled;
            button.addEventListener('click', onClick);
            container.appendChild(button);
        }

        async function runQuery() {
            if (!state.connected || runButton.disabled) return;
            const sql = sqlValue().trim();
            if (!sql) {
                notify('Nhập câu SQL trước khi chạy.', 'warning');
                return;
            }

            runButton.disabled = true;
            const originalText = runButton.innerHTML;
            runButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Đang chạy...</span>';
            resultSummary.textContent = 'Đang thực thi truy vấn...';

            try {
                const data = await request(apiBase + '/query', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ sql: sql })
                });
                state.query = data;
                state.queryPage = 1;
                state.querySort = { index: -1, direction: 'asc' };
                resultSearch.value = '';
                resultSummary.textContent = data.row_count + ' dòng · ' + data.duration_ms + ' ms'
                    + (data.truncated ? ' · Kết quả đã đạt giới hạn' : '');
                exportButton.disabled = data.rows.length === 0;
                renderQueryResults();
                setActivePane('results');
                if (data.truncated) {
                    notify('Đã giới hạn kết quả hiển thị để bảo vệ hệ thống.', 'info');
                }
                await loadHistory();
            } catch (error) {
                resultSummary.textContent = 'Truy vấn thất bại';
                queryPagination.replaceChildren();
                queryResult.replaceChildren();
                const message = document.createElement('div');
                message.className = 'db-result-error';
                message.textContent = error.message;
                queryResult.appendChild(message);
                exportButton.disabled = true;
                await loadHistory();
            } finally {
                runButton.disabled = false;
                runButton.innerHTML = originalText;
                if (editor) editor.focus();
            }
        }

        function downloadCsv() {
            if (!state.query || !state.query.rows.length) return;
            const escapeCell = function (value) {
                let text = value === null || typeof value === 'undefined' ? '' : String(value);
                if (/^[=+\-@\t\r]/.test(text)) text = "'" + text;
                return '"' + text.replace(/"/g, '""') + '"';
            };
            const lines = [state.query.columns.map(escapeCell).join(',')];
            state.query.rows.forEach(function (row) {
            lines.push(state.query.columns.map(function (column, index) {
                return escapeCell(Array.isArray(row) ? row[index] : row[column]);
                }).join(','));
            });

            const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'database-query-' + new Date().toISOString().replace(/[:.]/g, '-') + '.csv';
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(function () {
                URL.revokeObjectURL(url);
            }, 1000);
        }

        async function refreshTables() {
            try {
                const data = await request(apiBase + '/tables');
                state.tables = data.tables.map(function (item) { return item.name; });
                state.connected = true;
                root.dataset.connected = 'true';
                renderTableList(data.tables);
                runButton.disabled = false;
                const meta = document.querySelector('.db-connection-meta');
                meta.replaceChildren();
                const dot = document.createElement('span');
                dot.className = 'db-status-dot';
                dot.setAttribute('aria-hidden', 'true');
                const label = document.createElement('span');
                label.textContent = 'Đã kết nối';
                const database = document.createElement('code');
                database.textContent = data.connection.database;
                meta.append(dot, label, document.createTextNode(' · '), database);
                notify('Đã làm mới danh sách bảng.', 'success');
            } catch (error) {
                notify(error.message, 'danger');
            }
        }

        function renderTableList(tables) {
            tableList.replaceChildren();
            document.querySelector('.db-table-count').textContent = String(tables.length);
            tables.forEach(function (table) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'db-table-item';
                button.dataset.table = table.name;
                button.dataset.tableType = table.type;
                button.title = table.name;
                const icon = document.createElement('i');
                icon.className = 'bi ' + (table.type === 'VIEW' ? 'bi-eye' : 'bi-table');
                icon.setAttribute('aria-hidden', 'true');
                const label = document.createElement('span');
                label.textContent = table.name;
                button.append(icon, label);
                if (table.type === 'VIEW') {
                    const type = document.createElement('small');
                    type.textContent = 'VIEW';
                    button.appendChild(type);
                }
                tableList.appendChild(button);
            });
            applyTableFilter();
        }

        function applyTableFilter() {
            const term = tableSearch.value.trim().toLocaleLowerCase();
            tableList.querySelectorAll('[data-table]').forEach(function (item) {
                item.hidden = !item.dataset.table.toLocaleLowerCase().includes(term);
            });
        }

        async function selectTable(table) {
            state.selectedTable = table;
            state.browsePage = 1;
            state.browseSort = { column: '', direction: 'asc' };
            state.browseSearch = '';
            tableList.querySelectorAll('.db-table-item').forEach(function (item) {
                item.classList.toggle('active', item.dataset.table === table);
            });
            setSqlValue('SELECT * FROM ' + quoteIdentifier(table) + ';');
            if (window.innerWidth <= 767) {
                root.classList.remove('sidebar-open');
            }
            document.getElementById('dbResultSummary').textContent = table;

            try {
                const [structure] = await Promise.all([
                    request(apiBase + '/structure/' + encodeURIComponent(table)),
                    loadBrowse(table, 1)
                ]);
                if (state.selectedTable !== table) return;
                renderStructure(table, structure);
                setActivePane('browse');
            } catch (error) {
                notify(error.message, 'danger');
            }
        }

        async function loadBrowse(table, page) {
            const requestId = ++state.browseRequestId;
            const params = new URLSearchParams({
                page: String(page),
                page_size: '50',
                search: state.browseSearch,
                sort: state.browseSort.column,
                direction: state.browseSort.direction
            });
            const data = await request(apiBase + '/browse/' + encodeURIComponent(table) + '?' + params.toString());
            if (requestId !== state.browseRequestId || state.selectedTable !== table) return data;
            state.browsePage = data.page;
            renderBrowse(table, data);
            return data;
        }

        function renderStructure(table, structure) {
            const pane = document.getElementById('dbStructurePane');
            pane.replaceChildren();
            const wrap = document.createElement('div');
            wrap.className = 'db-structure-wrap';
            const heading = document.createElement('h3');
            heading.className = 'db-structure-heading';
            heading.textContent = 'Columns · ' + table;
            wrap.appendChild(heading);

            const columnRows = structure.columns.map(function (column) {
                return {
                    'Column Name': column.name,
                    'Data Type': column.data_type,
                    Nullable: column.nullable,
                    'Default Value': column.default_value,
                    'Primary Key': column.column_key === 'PRI' ? 'Yes' : '',
                    Extra: column.extra
                };
            });
            renderTable(wrap, ['Column Name', 'Data Type', 'Nullable', 'Default Value', 'Primary Key', 'Extra'], columnRows, false);

            const indexHeading = document.createElement('h3');
            indexHeading.className = 'db-structure-heading';
            indexHeading.textContent = 'Indexes';
            wrap.appendChild(indexHeading);
            if (structure.indexes.length) {
                const list = document.createElement('ul');
                list.className = 'db-index-list';
                structure.indexes.forEach(function (index) {
                    const item = document.createElement('li');
                    const unique = Number(index.non_unique) === 0 ? 'UNIQUE' : 'INDEX';
                    item.textContent = index.name + ' · ' + unique + ' · ' + index.column_name
                        + ' · ' + index.index_type + ' · #' + index.sequence;
                    list.appendChild(item);
                });
                wrap.appendChild(list);
            } else {
                const none = document.createElement('div');
                none.className = 'db-history-empty';
                none.textContent = 'Không có index.';
                wrap.appendChild(none);
            }
            pane.appendChild(wrap);
        }

        function renderBrowse(table, data) {
            const pane = document.getElementById('dbBrowsePane');
            pane.replaceChildren();
            const toolbar = document.createElement('div');
            toolbar.className = 'db-result-toolbar';
            const searchLabel = document.createElement('label');
            searchLabel.className = 'db-search-box db-result-search';
            const searchIcon = document.createElement('i');
            searchIcon.className = 'bi bi-search';
            const searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.placeholder = 'Tìm trong bảng...';
            searchInput.value = state.browseSearch;
            searchInput.autocomplete = 'off';
            searchLabel.append(searchIcon, searchInput);

            const pagination = document.createElement('div');
            pagination.className = 'db-result-pagination';
            const pageLabel = document.createElement('span');
            pageLabel.textContent = data.total
                ? 'Trang ' + data.page + '/' + data.pages + ' · ' + data.total + ' dòng'
                : '0 dòng';
            pagination.appendChild(pageLabel);
            appendPageButton(pagination, '‹', data.page > 1, function () {
                loadBrowse(table, data.page - 1).catch(function (error) { notify(error.message, 'danger'); });
            });
            appendPageButton(pagination, '›', data.page < data.pages, function () {
                loadBrowse(table, data.page + 1).catch(function (error) { notify(error.message, 'danger'); });
            });
            toolbar.append(searchLabel, pagination);
            pane.appendChild(toolbar);

            const tableWrap = document.createElement('div');
            tableWrap.className = 'db-result-table-wrap';
            const dataTable = document.createElement('table');
            dataTable.className = 'db-data-table';
            const thead = document.createElement('thead');
            const headerRow = document.createElement('tr');
            data.columns.forEach(function (column) {
                const th = document.createElement('th');
                const sortButton = document.createElement('button');
                sortButton.type = 'button';
                sortButton.textContent = column + (
                    state.browseSort.column === column
                        ? (state.browseSort.direction === 'asc' ? ' ▲' : ' ▼')
                        : ''
                );
                sortButton.addEventListener('click', function () {
                    if (state.browseSort.column === column) {
                        state.browseSort.direction = state.browseSort.direction === 'asc' ? 'desc' : 'asc';
                    } else {
                        state.browseSort = { column: column, direction: 'asc' };
                    }
                    loadBrowse(table, 1).catch(function (error) { notify(error.message, 'danger'); });
                });
                th.appendChild(sortButton);
                headerRow.appendChild(th);
            });
            thead.appendChild(headerRow);
            dataTable.appendChild(thead);
            const tbody = document.createElement('tbody');
            data.rows.forEach(function (row) {
                const tr = document.createElement('tr');
                data.columns.forEach(function (column) {
                    const td = document.createElement('td');
                    const value = row[column];
                    if (value === null || typeof value === 'undefined') {
                        td.className = 'db-null';
                        td.textContent = 'NULL';
                    } else {
                        td.textContent = String(value);
                        td.title = String(value);
                    }
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });
            dataTable.appendChild(tbody);
            tableWrap.appendChild(dataTable);
            pane.appendChild(tableWrap);

            searchInput.addEventListener('input', function () {
                window.clearTimeout(state.browseTimer);
                state.browseSearch = searchInput.value.trim();
                state.browseTimer = window.setTimeout(function () {
                    loadBrowse(table, 1).catch(function (error) { notify(error.message, 'danger'); });
                }, 250);
            });
            resultSummary.textContent = table + ' · ' + data.total + ' dòng';
        }

        async function loadHistory() {
            try {
                const history = await request(apiBase + '/history');
                renderHistory(history);
            } catch (error) {
                historyList.textContent = error.message;
            }
        }

        function renderHistory(history) {
            historyList.replaceChildren();
            if (!history.length) {
                const empty = document.createElement('div');
                empty.className = 'db-history-empty';
                empty.textContent = 'Chưa có truy vấn trong phiên này.';
                historyList.appendChild(empty);
                return;
            }

            history.forEach(function (entry) {
                const item = document.createElement('div');
                item.className = 'db-history-item';
                const sqlButton = document.createElement('button');
                sqlButton.type = 'button';
                sqlButton.textContent = entry.sql;
                sqlButton.title = entry.sql;
                sqlButton.addEventListener('click', function () {
                    setSqlValue(entry.sql);
                    historyPanel.hidden = true;
                });
                const meta = document.createElement('div');
                meta.className = 'db-history-meta';
                const status = document.createElement('span');
                status.className = entry.success ? '' : 'db-history-failed';
                status.textContent = (entry.success ? entry.row_count + ' dòng' : 'Lỗi')
                    + ' · ' + entry.duration_ms + ' ms';
                const time = document.createElement('time');
                time.dateTime = entry.executed_at;
                time.textContent = new Date(entry.executed_at).toLocaleString('vi-VN');
                meta.append(status, time);
                const user = document.createElement('div');
                user.className = 'db-history-meta';
                user.textContent = entry.user;
                item.append(sqlButton, meta, user);
                historyList.appendChild(item);
            });
        }

        function formatSql(sql) {
            const keywords = new Set([
                'select', 'from', 'where', 'group', 'order', 'having', 'limit', 'offset',
                'join', 'left', 'right', 'inner', 'outer', 'cross', 'on', 'and', 'or',
                'as', 'asc', 'desc', 'distinct', 'show', 'describe', 'desc', 'explain',
                'union', 'all', 'null', 'is', 'not', 'in', 'like', 'between', 'case',
                'when', 'then', 'else', 'end', 'count', 'sum', 'avg', 'min', 'max'
            ]);
            const clauses = new Set(['from', 'where', 'group', 'order', 'having', 'limit', 'offset', 'union', 'join']);
            let output = '';
            let index = 0;
            let quote = '';
            while (index < sql.length) {
                const char = sql[index];
                if (quote) {
                    output += char;
                    if (char === '\\' && quote !== '`' && index + 1 < sql.length) {
                        output += sql[index + 1];
                        index += 2;
                        continue;
                    }
                    if (char === quote && sql[index + 1] === quote) {
                        output += sql[index + 1];
                        index += 2;
                        continue;
                    }
                    if (char === quote) quote = '';
                    index++;
                    continue;
                }
                if (char === "'" || char === '"' || char === '`') {
                    quote = char;
                    output += char;
                    index++;
                    continue;
                }
                if (/[A-Za-z_]/.test(char)) {
                    let end = index + 1;
                    while (end < sql.length && /[A-Za-z0-9_$]/.test(sql[end])) end++;
                    const word = sql.slice(index, end);
                    const lower = word.toLowerCase();
                    const upper = keywords.has(lower) ? lower.toUpperCase() : word;
                    if (clauses.has(lower) && output.trim() !== '') {
                        output = output.trimEnd() + '\n    ';
                    }
                    output += upper;
                    index = end;
                    continue;
                }
                output += char;
                index++;
            }
            return output.replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
        }

        root.addEventListener('click', function (event) {
            const tableButton = event.target.closest('[data-table]');
            if (tableButton) {
                selectTable(tableButton.dataset.table);
                return;
            }
            const tab = event.target.closest('[data-result-tab]');
            if (tab) {
                setActivePane(tab.dataset.resultTab);
            }
        });

        runButton.addEventListener('click', runQuery);
        exportButton.addEventListener('click', downloadCsv);
        document.getElementById('dbClearBtn').addEventListener('click', function () {
            setSqlValue('');
            state.query = null;
            exportButton.disabled = true;
        });
        document.getElementById('dbCopyBtn').addEventListener('click', function () {
            navigator.clipboard.writeText(sqlValue()).then(function () {
                notify('Đã sao chép câu SQL.', 'success');
            }).catch(function () {
                notify('Không thể sao chép. Hãy kiểm tra quyền clipboard của trình duyệt.', 'warning');
            });
        });
        document.getElementById('dbFormatBtn').addEventListener('click', function () {
            setSqlValue(formatSql(sqlValue()));
        });
        document.getElementById('dbRefreshBtn').addEventListener('click', refreshTables);
        document.getElementById('dbCollapseSidebar').addEventListener('click', function () {
            if (window.innerWidth <= 767) {
                root.classList.toggle('sidebar-open');
            } else {
                root.classList.toggle('sidebar-collapsed');
            }
        });
        document.getElementById('dbMobileSidebarBtn').addEventListener('click', function () {
            root.classList.toggle('sidebar-open');
        });
        document.getElementById('dbHistoryBtn').addEventListener('click', function () {
            historyPanel.hidden = !historyPanel.hidden;
            if (!historyPanel.hidden) loadHistory();
        });
        document.getElementById('dbCloseHistory').addEventListener('click', function () {
            historyPanel.hidden = true;
        });
        document.getElementById('dbThemeBtn').addEventListener('click', function () {
            const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            root.dataset.theme = theme;
            try {
                window.localStorage.setItem('agri-database-explorer-theme', theme);
            } catch (error) {
                // Theme still changes for this page when storage is unavailable.
            }
            if (editor) editor.setOption('theme', theme === 'dark' ? 'material-darker' : 'default');
        });
        tableSearch.addEventListener('input', applyTableFilter);
        resultSearch.addEventListener('input', function () {
            state.queryPage = 1;
            renderQueryResults();
        });
        if (editor) {
            editor.on('cursorActivity', setEditorPosition);
            editor.on('change', setEditorPosition);
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === '/' && !event.ctrlKey && !event.metaKey &&
                !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                event.preventDefault();
                tableSearch.focus();
            }
            if (event.key === 'Escape') historyPanel.hidden = true;
        });

        let savedTheme = null;
        try {
            savedTheme = window.localStorage.getItem('agri-database-explorer-theme');
        } catch (error) {
            savedTheme = null;
        }
        if (savedTheme === 'dark') {
            root.dataset.theme = 'dark';
            if (editor) editor.setOption('theme', 'material-darker');
        }
    });
})();
