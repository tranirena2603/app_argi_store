<?php
$connection = isset($connection) && is_array($connection) ? $connection : null;
$tables = isset($tables) && is_array($tables) ? $tables : [];
$connectionError = isset($connectionError) && is_string($connectionError) ? $connectionError : null;
?>
<div class="db-explorer" id="databaseExplorer"
     data-api-base="<?= e(url('/api/database')) ?>"
     data-connected="<?= $connection !== null ? 'true' : 'false' ?>">
    <header class="db-toolbar">
        <div class="db-toolbar-brand">
            <span class="db-brand-icon"><i class="bi bi-database-gear"></i></span>
            <div>
                <h2>Database Explorer</h2>
                <div class="db-connection-meta">
                    <?php if ($connection !== null): ?>
                        <span class="db-status-dot" aria-hidden="true"></span>
                        <span>Đã kết nối</span>
                        <span class="db-meta-separator">·</span>
                        <code><?= e($connection['database'] ?? '') ?></code>
                        <span class="db-meta-separator">·</span>
                        <span>MySQL <?= e($connection['server'] ?? '') ?></span>
                    <?php else: ?>
                        <span class="db-status-dot db-status-offline" aria-hidden="true"></span>
                        <span>Chưa kết nối</span>
                        <span class="db-meta-separator">·</span>
                        <span>Tài khoản MySQL chỉ đọc chưa sẵn sàng</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="db-toolbar-actions">
            <button type="button" class="btn btn-sm btn-outline-secondary db-mobile-sidebar-toggle"
                    id="dbMobileSidebarBtn" aria-label="Mở danh sách bảng">
                <i class="bi bi-layout-sidebar-inset"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="dbRefreshBtn" title="Làm mới">
                <i class="bi bi-arrow-clockwise"></i><span>Làm mới</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="dbHistoryBtn">
                <i class="bi bi-clock-history"></i><span>Lịch sử</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="dbThemeBtn" aria-label="Đổi giao diện">
                <i class="bi bi-moon-stars"></i><span>Giao diện</span>
            </button>
        </div>
    </header>

    <?php if ($connectionError !== null): ?>
        <div class="db-connection-warning" role="status">
            <i class="bi bi-exclamation-triangle"></i>
            <div>
                <strong>Explorer đang tạm khóa.</strong>
                <span><?= e($connectionError) ?> Cấu hình <code>DB_EXPLORER_USERNAME</code> và
                    <code>DB_EXPLORER_PASSWORD</code> bằng tài khoản chỉ đọc được giới hạn trên database ứng dụng.
                    Không sử dụng tài khoản root.</span>
            </div>
        </div>
    <?php endif; ?>

    <div class="db-workspace">
        <aside class="db-sidebar" id="dbSidebar">
            <div class="db-sidebar-heading">
                <div>
                    <span class="db-sidebar-label">DATABASE</span>
                    <strong><?= e($connection['database'] ?? 'Chưa kết nối') ?></strong>
                </div>
                <button type="button" class="db-icon-button" id="dbCollapseSidebar" aria-label="Thu gọn danh sách bảng">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
            </div>
            <label class="db-search-box">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" id="dbTableSearch" placeholder="Tìm bảng..." autocomplete="off">
                <kbd>/</kbd>
            </label>
            <div class="db-table-list-heading">
                <span>BẢNG / VIEW</span>
                <span class="db-table-count"><?= count($tables) ?></span>
            </div>
            <nav class="db-table-list" id="dbTableList" aria-label="Danh sách bảng">
                <?php foreach ($tables as $table): ?>
                    <button type="button" class="db-table-item"
                            data-table="<?= e($table['name']) ?>"
                            data-table-type="<?= e($table['type']) ?>"
                            title="<?= e($table['name']) ?>">
                        <i class="bi <?= $table['type'] === 'VIEW' ? 'bi-eye' : 'bi-table' ?>" aria-hidden="true"></i>
                        <span><?= e($table['name']) ?></span>
                        <?php if ($table['type'] === 'VIEW'): ?><small>VIEW</small><?php endif; ?>
                    </button>
                <?php endforeach; ?>
                <?php if ($tables === [] && $connection !== null): ?>
                    <div class="db-empty-list">Database chưa có bảng hiển thị.</div>
                <?php endif; ?>
            </nav>
            <div class="db-sidebar-footer">
                <span class="db-status-dot" aria-hidden="true"></span>
                <span>Kết nối chỉ đọc</span>
                <span class="db-sidebar-footer-spacer"></span>
                <kbd>MySQL</kbd>
            </div>
        </aside>

        <button type="button" class="db-resizer db-sidebar-resizer" id="dbSidebarResizer"
                role="separator" aria-orientation="vertical" aria-label="Thay đổi chiều rộng danh sách bảng"
                aria-valuemin="180" aria-valuemax="420" aria-valuenow="248" tabindex="0"
                title="Kéo để thay đổi chiều rộng danh sách bảng">
            <span aria-hidden="true"></span>
        </button>

        <main class="db-main">
            <div class="db-editor-card">
                <div class="db-panel-heading">
                    <div class="db-panel-title">
                        <i class="bi bi-terminal" aria-hidden="true"></i>
                        <strong>SQL Editor</strong>
                        <span class="db-readonly-badge"><i class="bi bi-shield-lock"></i> READ ONLY</span>
                    </div>
                    <div class="db-editor-actions">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dbFormatBtn">
                            <i class="bi bi-text-indent-left"></i><span>Format</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dbCopyBtn">
                            <i class="bi bi-clipboard"></i><span>Copy</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dbClearBtn">
                            <i class="bi bi-eraser"></i><span>Clear</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="dbExportBtn" disabled>
                            <i class="bi bi-download"></i><span>CSV</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-agri" id="dbRunBtn" <?= $connection === null ? 'disabled' : '' ?>>
                            <i class="bi bi-play-fill"></i><span>Chạy truy vấn</span><kbd>Ctrl ↵</kbd>
                        </button>
                    </div>
                </div>
                <div class="db-editor-shell">
                    <textarea id="dbSqlEditor" aria-label="Nhập câu truy vấn SQL" spellcheck="false">SELECT TABLE_NAME, TABLE_TYPE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;</textarea>
                </div>
                <div class="db-editor-footer">
                    <span><i class="bi bi-info-circle"></i> Chỉ SELECT, SHOW, DESCRIBE và EXPLAIN</span>
                    <span id="dbEditorPosition">Ln 1, Col 1</span>
                    <span>MySQL · UTF-8</span>
                </div>
            </div>

            <button type="button" class="db-resizer db-results-resizer" id="dbResultsResizer"
                    role="separator" aria-orientation="horizontal" aria-label="Thay đổi chiều cao SQL Editor và kết quả"
                    aria-valuemin="180" aria-valuemax="700" aria-valuenow="300" tabindex="0"
                    title="Kéo để thay đổi chiều cao SQL Editor và kết quả">
                <span aria-hidden="true"></span>
            </button>

            <section class="db-results-card">
                <div class="db-results-header">
                    <div class="db-result-tabs" role="tablist" aria-label="Kết quả Explorer">
                        <button type="button" class="db-result-tab active" data-result-tab="results" role="tab" aria-selected="true">
                            <i class="bi bi-table"></i> Kết quả
                        </button>
                        <button type="button" class="db-result-tab" data-result-tab="structure" role="tab" aria-selected="false">
                            <i class="bi bi-diagram-3"></i> Cấu trúc
                        </button>
                        <button type="button" class="db-result-tab" data-result-tab="browse" role="tab" aria-selected="false">
                            <i class="bi bi-grid"></i> Dữ liệu bảng
                        </button>
                    </div>
                    <div class="db-result-summary" id="dbResultSummary">Chưa có truy vấn</div>
                </div>
                <div class="db-result-pane active" id="dbResultsPane" data-result-pane="results">
                    <div class="db-result-toolbar">
                        <label class="db-search-box db-result-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" id="dbResultSearch" placeholder="Lọc kết quả..." autocomplete="off">
                        </label>
                        <div class="db-result-pagination" id="dbQueryPagination"></div>
                    </div>
                    <div class="db-result-table-wrap" id="dbQueryResult">
                        <div class="db-result-empty">
                            <span class="db-empty-icon"><i class="bi bi-braces"></i></span>
                            <strong>Chạy truy vấn để xem kết quả</strong>
                            <span>Nhấn Ctrl + Enter hoặc nút Chạy truy vấn.</span>
                        </div>
                    </div>
                </div>
                <div class="db-result-pane" id="dbStructurePane" data-result-pane="structure">
                    <div class="db-result-empty">
                        <span class="db-empty-icon"><i class="bi bi-diagram-3"></i></span>
                        <strong>Chọn bảng để xem cấu trúc</strong>
                        <span>Chọn một bảng từ danh sách bên trái.</span>
                    </div>
                </div>
                <div class="db-result-pane" id="dbBrowsePane" data-result-pane="browse">
                    <div class="db-result-empty">
                        <span class="db-empty-icon"><i class="bi bi-grid"></i></span>
                        <strong>Chọn bảng để duyệt dữ liệu</strong>
                        <span>Dữ liệu được tải theo từng trang, tối đa 100 dòng mỗi lần.</span>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <section class="db-history-panel" id="dbHistoryPanel" hidden aria-label="Lịch sử truy vấn">
        <div class="db-history-header">
            <div><i class="bi bi-clock-history"></i><strong>Lịch sử truy vấn</strong></div>
            <button type="button" class="db-icon-button" id="dbCloseHistory" aria-label="Đóng lịch sử">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="db-history-list" id="dbHistoryList"></div>
    </section>
</div>
