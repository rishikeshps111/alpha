@extends('follow-up.hr.layout')
@section('title', 'Check Now')
@push('head')
    <style>
        .check-now-panel {
            padding: 18px !important;
            border-radius: 12px;
            background: #fff;
        }

        .check-now-scroll {
            max-height: calc(100vh - 210px);
            overflow: auto;
        }

        #checkNowTable {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        #checkNowTable th,
        #checkNowTable td {
            border: 1px solid #d8d8d8;
            text-align: center;
            vertical-align: middle;
        }

        #checkNowTable thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            height: 64px;
            padding: 14px;
            background: #10586d;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
        }

        #checkNowTable tbody td {
            position: relative;
            height: 68px;
            padding: 10px 15px;
            background: #fff;
            color: #171717;
            font-size: 16px;
        }

        #checkNowTable th:nth-child(1) {
            width: 18%;
        }

        #checkNowTable th:nth-child(2) {
            width: 8%;
        }

        #checkNowTable th:nth-child(3) {
            width: 20%;
        }

        #checkNowTable th:nth-child(4) {
            width: 18%;
        }

        #checkNowTable th:nth-child(5) {
            width: 24%;
        }

        #checkNowTable th:nth-child(6) {
            width: 12%;
        }

        #checkNowTable .is-input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        #checkNowTable .row-field {
            width: 100%;
            height: 47px;
            padding: 9px 15px;
            border: 1px solid #d8dfe5;
            border-radius: 7px;
            background-color: #fff;
            color: #343a40;
            font-size: 18px;
            text-align: left;
        }

        #checkNowTable .row-field:disabled,
        #checkNowTable .row-field[readonly] {
            opacity: 1;
            background-color: #fff;
            color: #343a40;
        }

        #checkNowTable .name-field {
            font-size: 16px;
            color: #111;
        }

        #checkNowTable .mark-input {
            text-align: left;
        }

        #checkNowTable .mark-status {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            display: block;
            font-size: 10px;
            color: #777;
        }

        #checkNowTable .mark-status.saved {
            color: #14952c;
        }

        #checkNowTable .mark-status.error {
            color: #b42318;
        }

        #checkNowTable .contact-links {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        #checkNowTable .contact-links a {
            display: inline-flex;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            flex: none;
            border-radius: 6px;
            background: #14952c;
            color: #fff;
            text-decoration: none;
        }

        #checkNowTable .contact-links a:hover {
            background: #0f7823;
            color: #fff;
        }

        #checkNowTable .contact-links i {
            font-size: 16px;
        }

        .check-now-load {
            padding: 14px;
            text-align: center;
            color: #697984;
            font-size: 14px;
        }

        .check-now-load button {
            border: 0;
            background: transparent;
            color: #10586d;
            text-decoration: underline;
        }

        @media (max-width: 767px) {
            .check-now-scroll {
                max-height: 70vh;
            }

            #checkNowTable {
                min-width: 1050px;
            }
        }
    </style>
@endpush
@section('content')
    <div class="col-lg-12 mb-3">
        <div class="main-table-container check-now-panel">
            <div class="check-now-scroll" id="checkNowScroll">
                <table id="checkNowTable" aria-label="Program status for users assigned to this HR">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>IS</th>
                            <th>Current Day</th>
                            <th>Gap</th>
                            <th>Mark</th>
                            <th>Call</th>
                        </tr>
                    </thead>
                    <tbody id="checkNowRows">
                        @include('follow-up.hr.partials.check-now-rows')
                    </tbody>
                </table>
                @if($rows->isEmpty())
                <div class="check-now-load">No users added yet.</div>@endif
                <div id="checkNowLoad" class="check-now-load" aria-live="polite" @if(!$nextCursor) hidden @endif></div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        (() => {
            const table = document.getElementById('checkNowTable');
            const rows = document.getElementById('checkNowRows');
            const scroll = document.getElementById('checkNowScroll');
            const loadTarget = document.getElementById('checkNowLoad');
            const statusTimers = new WeakMap();
            let cursor = @json($nextCursor);
            let loading = false;
            async function loadMore() {
                if (!cursor || loading) return;
                loading = true;
                loadTarget.textContent = 'Loading…';
                try {
                    const url = new URL(@json(route('follow-up.hr.check-now')), window.location.href);
                    url.searchParams.set('cursor', cursor);
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (!response.ok) throw new Error('Unable to load');
                    const data = await response.json();
                    rows.insertAdjacentHTML('beforeend', data.html);
                    cursor = data.next_cursor;
                    loadTarget.hidden = !cursor;
                    loadTarget.textContent = '';
                    if (cursor) observer.observe(loadTarget);
                    else observer.disconnect();
                } catch (error) {
                    observer.unobserve(loadTarget);
                    loadTarget.innerHTML = '<button type="button">Unable to load more. Retry</button>';
                    loadTarget.querySelector('button').addEventListener('click', loadMore, { once: true });
                } finally {
                    loading = false;
                }
            }
            const observer = new IntersectionObserver(entries => {
                if (entries.some(entry => entry.isIntersecting)) loadMore();
            }, { root: scroll, rootMargin: '250px' });
            if (cursor) observer.observe(loadTarget);
            table.addEventListener('change', async event => {
                if (!event.target.matches('.is-input')) return;
                const input = event.target;
                const checked = input.checked;
                const status = input.nextElementSibling;
                input.disabled = true;
                status.textContent = 'Saving…';
                try {
                    const response = await fetch(input.dataset.url, {
                        method: 'PATCH', credentials: 'same-origin',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                        body: JSON.stringify({is_reviewed: checked})
                    });
                    if (!response.ok) throw new Error('Save failed');
                    status.textContent = 'Saved';
                } catch (error) {
                    input.checked = !checked;
                    status.textContent = 'Not saved. Retry.';
                } finally {
                    input.disabled = false;
                }
            });
            table.addEventListener('change', async event => {
                if (!event.target.matches('.mark-input')) return;
                const input = event.target;
                const status = input.nextElementSibling;
                const value = input.value.trim();
                clearTimeout(statusTimers.get(status));
                status.classList.remove('saved');
                if (value !== '' && (!input.checkValidity() || !/^\d+$/.test(value))) {
                    input.value = input.dataset.saved;
                    status.textContent = 'Enter 0 to 100.';
                    status.classList.add('error');
                    return;
                }
                if (value === input.dataset.saved) return;
                input.disabled = true;
                status.classList.remove('error');
                status.textContent = 'Saving…';
                try {
                    const response = await fetch(input.dataset.url, {
                        method: 'PATCH', credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json', 'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ mark: value === '' ? null : Number(value) })
                    });
                    if (!response.ok) throw new Error('Save failed');
                    const data = await response.json();
                    input.dataset.saved = data.mark === null ? '' : String(data.mark);
                    input.value = input.dataset.saved;
                    status.textContent = 'Saved';
                    status.classList.add('saved');
                    statusTimers.set(status, setTimeout(() => {
                        status.textContent = '';
                        status.classList.remove('saved');
                    }, 7000));
                } catch (error) {
                    input.value = input.dataset.saved;
                    status.textContent = 'Not saved. Retry.';
                    status.classList.add('error');
                } finally {
                    input.disabled = false;
                }
            });
        })();
    </script>
@endpush
