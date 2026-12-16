<style>
    .gd-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }

    @media (min-width: 768px) {
        .gd-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 1200px) {
        .gd-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    .gd-card {
        display: flex;
        flex-direction: column;
        border: 1px solid #e6e6e6;
        border-radius: 0.6rem;
        background: #fff;
        overflow: hidden;
    }

    .gd-card.is-hidden {
        display: none;
    }

    .gd-card__head {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.45rem 0.55rem;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
    }

    .gd-card__toggle {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex: 1;
        min-width: 0;
        padding: 0;
        border: 0;
        background: transparent;
        text-align: left;
        cursor: pointer;
    }

    .gd-caret {
        font-size: 0.75rem;
        color: #6c757d;
        transition: transform 0.15s ease;
    }

    .gd-card.is-open .gd-caret {
        transform: rotate(180deg);
    }

    .gd-card__title {
        font-weight: 700;
        color: #198754;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .gd-card__items {
        display: none;
        flex-wrap: wrap;
        gap: 0.3rem;
        padding: 0.6rem;
        max-height: 280px;
        overflow: auto;
    }

    .gd-card.is-open .gd-card__items {
        display: flex;
    }

    .gd-chip {
        font-size: 0.78rem;
        padding: 0.15rem 0.45rem;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        background: #fff;
        white-space: nowrap;
    }

    .gd-chip.is-match {
        background: #fff3cd;
        border-color: #ffc107;
    }
</style>

<main class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md">
                    <input id="gdSearch" type="search" class="form-control form-control-sm" placeholder="Cari grup / item...">
                </div>
                <div class="col-auto">
                    <span class="badge bg-secondary" id="gdCount"></span>
                </div>
                <div class="col-auto">
                    <button class="btn btn-sm btn-outline-secondary" id="gdToggleAll" type="button">Buka semua</button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div id="gdEmpty" class="text-muted small d-none">Tidak ada yang cocok.</div>
            <div class="gd-grid" id="gdList">
                <?php foreach ($data as $a) {
                    $c_item = count($a['item']);
                    $note = trim((string) $a['note']);
                ?>
                    <section class="gd-card" data-group-id="<?= $a['id_detail_group'] ?>">
                        <header class="gd-card__head">
                            <button type="button" class="gd-card__toggle" data-gd-toggle>
                                <span class="gd-caret">&#9660;</span>
                                <span class="gd-card__title"><?= strtoupper($a['detail_group']) ?></span>
                                <?php if ($note !== "") { ?>
                                    <small class="text-muted text-truncate">(<?= htmlspecialchars($note) ?>)</small>
                                <?php } ?>
                                <span class="badge bg-light text-dark gd-count"><?= $c_item ?></span>
                            </button>
                            <button onclick="chgActionMulti(<?= $a['id_detail_group'] ?>,'<?= $a['detail_group'] ?>')" type="button" class="btn btn-sm btn-success bg-gradient text-nowrap" data-bs-toggle="modal" data-bs-target="#itemMulti">+ Item</button>
                        </header>
                        <div class="gd-card__items">
                            <?php if ($c_item == 0) { ?>
                                <span class="text-muted small">Belum ada item.</span>
                            <?php } else {
                                foreach ($a['item'] as $di) { ?>
                                    <span class="gd-chip" data-id="<?= $di['id_detail_item'] ?>"><?= strtoupper($di['detail_item']) ?></span>
                            <?php }
                            } ?>
                        </div>
                    </section>
                <?php } ?>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="itemMulti" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Menambah MULTI <span class="text-success groupDetail"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addItemMulti" action="<?= PV::BASE_URL ?>Group_Detail_CS/add_item_multi" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Item Detail - <small>Pisahkan dengan Koma ( , )</small></label>
                        <input type="text" name="item" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-bs-dismiss="modal">Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
    var addItemMultiAction = $("form#addItemMulti").attr('action');

    function chgActionMulti(id_detail_group, group) {
        var newAction = addItemMultiAction + "/" + id_detail_group;
        $('form#addItemMulti').attr('action', newAction);
        $('span.groupDetail').html(group);
    }

    function gdFilter() {
        var q = ($('#gdSearch').val() || '').trim().toLowerCase();
        var visible = 0;
        $('#gdList').find('.gd-card').each(function() {
            var card = $(this);
            var match = q === '' || card.text().toLowerCase().indexOf(q) !== -1;
            card.toggleClass('is-hidden', !match);
            if (match) visible++;

            if (q === '') {
                card.find('.gd-chip').removeClass('is-match');
            } else {
                card.toggleClass('is-open', match);
                card.find('.gd-chip').each(function() {
                    $(this).toggleClass('is-match', $(this).text().toLowerCase().indexOf(q) !== -1);
                });
            }
        });

        $('#gdCount').text(visible + ' grup');
        $('#gdEmpty').toggleClass('d-none', visible !== 0);
        if (q !== '' && visible === 0) {
            $('#gdEmpty').removeClass('d-none');
        }
    }

    $(document).off('click.gdToggle').on('click.gdToggle', '[data-gd-toggle]', function() {
        $(this).closest('.gd-card').toggleClass('is-open');
    });

    var gdAllOpen = false;

    $(document).off('click.gdAll').on('click.gdAll', '#gdToggleAll', function() {
        gdAllOpen = !gdAllOpen;
        $(this).text(gdAllOpen ? 'Tutup semua' : 'Buka semua');
        $('#gdList').find('.gd-card:not(.is-hidden)').toggleClass('is-open', gdAllOpen);
    });

    $(document).off('input.gdSearch').on('input.gdSearch', '#gdSearch', gdFilter);
    gdFilter();

    $("form#addItemMulti").off('submit.gdAdd').on('submit.gdAdd', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        var $form = $(this);
        if ($form.data('submitting')) {
            return;
        }

        $form.data('submitting', true);
        var $submit = $form.find(':submit');
        $submit.prop('disabled', true);

        var action = $form.attr('action');
        var gid = action.split('/').pop();
        var $card = $('#gdList').find('.gd-card[data-group-id="' + gid + '"]');

        $.ajax({
            url: action,
            data: $form.serialize(),
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                if (!res || res.status !== true) {
                    alert((res && res.message) || 'Gagal menambah item');
                    return;
                }

                var items = res.items || [];
                var $box = $card.find('.gd-card__items');
                $box.empty();

                if (!items.length) {
                    $box.append('<span class="text-muted small">Belum ada item.</span>');
                } else {
                    $.each(items, function(i, it) {
                        $('<span class="gd-chip"></span>').attr('data-id', it.id).text(it.name).appendTo($box);
                    });
                }

                $card.find('.gd-count').text(items.length);
                $card.removeClass('is-hidden').addClass('is-open');
                $form.find('input[name="item"]').val('');

                if (res.duplicated && res.duplicated.length) {
                    alert('Duplikat diabaikan: ' + res.duplicated.join(', '));
                }

                gdFilter();
            },
            error: function() {
                alert('Gagal menambah item');
            },
            complete: function() {
                $form.data('submitting', false);
                $submit.prop('disabled', false);
            }
        });
    });
</script>
