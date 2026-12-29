<div>
    <div class="overlay d-none" wire:loading.class.remove="d-none" wire:target="previousPage, nextPage, gotoPage, projectCode, workAreaSelected, statusSelected, loadedSelected, visibleColumns,showAll">
        <div class="spinner-grow" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
    </div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-6 row-gap-4">

        <div class="d-flex flex-column justify-content-center">
          <h4 class="mb-1">Registro de movimientos</h4>
          <p class="mb-0">Registre los movimientos de materiales en el almacén</p>
        </div>
        <div class="d-flex align-content-center flex-wrap gap-4">
            <div class="d-flex gap-4">
                <button class="btn btn-primary waves-effect" wire:click="save" wire:loading.attr="disabled">Guardar</button>
            </div>
        </div>

    </div>
    @if (count($movementErrors))
        <div class="alert alert-danger alert-dismissible">
            <strong>No se pudo registrar el movimiento:</strong>
            <ul class="mb-0">
                @foreach ($movementErrors as $error)
                    <li>{{ $error['message'] }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label">Tipo de movimiento</label>
            <select class="form-select" wire:model.live="movementTypeSelected">
                @foreach ($movementTypes as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            @error('movementTypeSelected') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-3">
            <div wire:ignore>
                <label for="entryDate" class="form-label">Fecha y hora</label>
                <input
                type="text"
                class="form-control"
                placeholder="DD-MM-YYYY HH:MM"
                id="entryDate"
                readonly="true"
                value="{{$entryDate}}"
                />
            </div>
            @error('entryDate')
                <p class="text-danger small mb-0 lh-1">{{ $message }}</p>
            @enderror
        </div>
        
        <div class="col-md-3">
            <label for="projectId" class="form-label">Proyecto</label>
            <div wire:ignore>
                <select class="form-select" id="projectId" style="width: 100%">
                    <option value=""></option>
                </select>
            </div>
            @error('projectCode')
                <p class="text-danger small mb-0 lh-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="col-md-2">
            <label class="form-label">Desde solicitud (ID)</label>
            <div class="input-group">
                <input type="text" class="form-control" wire:model="requestId">
                <button type="button" class="btn btn-outline-secondary" wire:click="loadRequest">Cargar</button>
            </div>
            @error('requestId') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>

        @if ($this->needsReservation)
            <div class="col-md-3">
                <label class="form-label">Nro. de reserva</label>
                <select class="form-select" wire:model.live="reservationNumber">
                    <option value="">Seleccione...</option>
                    @foreach ($reservationOptions as $number)
                        <option value="{{ $number }}">{{ $number }}</option>
                    @endforeach
                </select>
                @error('reservationNumber') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        @endif

        @if ($this->needsBuilderAndFiscal)
            <div class="col-md-3">
                <label class="form-label">Fiscal</label>
                <select class="form-select" wire:model.live="fiscalId">
                    <option value="">Seleccione...</option>
                    @foreach ($this->fiscals as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                @error('fiscalId') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Constructor</label>
                <select class="form-select" wire:model.live="builderId">
                    <option value="">Seleccione...</option>
                    @foreach ($this->builders as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                @error('builderId') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        @endif
    </div>

    <div class="row g-2 mb-3 align-items-start">
        <div class="col-md-5 position-relative">
            <input type="text" class="form-control" placeholder="Buscar material por codigo o descripcion (min. 2 letras)"
                   wire:model.live.debounce.300ms="materialSearch" autocomplete="off">
            @if ($this->materialResults->count())
                <div class="list-group position-absolute w-100 shadow" style="z-index:10; max-height:300px; overflow:auto;">
                    @foreach ($this->materialResults as $m)
                        <button type="button" class="list-group-item list-group-item-action"
                                wire:click="addMaterial({{ $m->id_mat }})" wire:key="mr-{{ $m->id_mat }}">
                            <strong>{{ $m->code_mat }}</strong> {{ $m->description_mat }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="col-md-7">
            <button type="button" class="btn btn-outline-primary" wire:click="showAll">Mostrar todos</button>
            <button type="button" class="btn btn-outline-secondary" wire:click="clearLines">Limpiar</button>
        </div>
        <div class="col-md-12">
            <div class="card shadow-lg">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover table-striped mb-0 small">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th style="width:150px">Estado</th>
                                    <th style="width:160px">Tension</th>
                                    <th class="text-end">Pend. CRE</th>
                                    <th class="text-end">En almacen</th>
                                    <th class="text-end">Almacen general</th>
                                    <th class="text-end">Entregado (neto)</th>
                                    <th style="width:150px">Cantidad</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $lines = collect($lines)->sortBy('description')->values()->all();
                                @endphp
                                @forelse ($lines as $i => $line)
                                    @php
                                        $info = $this->lineInfo($line);
                                        $hasError = collect($movementErrors)->contains(fn ($e) => in_array($i, $e['lines'] ?? [], true));
                                    @endphp
                                    <tr wire:key="{{ $line['uid'] }}" class="{{ $hasError ? 'table-danger' : '' }}">
                                        <td><strong>{{ $line['code'] }}</strong><br><small>{{ $line['description'] }}</small></td>
                                        <td>
                                            <select class="form-select form-select-sm" wire:model.live="lines.{{ $i }}.status">
                                                <option value="1">Nuevo</option>
                                                <option value="2">Viejo</option>
                                                <option value="3">Retirado en buen estado</option>
                                                <option value="4">Indefinido</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm" wire:model.live="lines.{{ $i }}.tension">
                                                <option value="1">Media</option>
                                                <option value="2">Baja</option>
                                                <option value="3">Transformador</option>
                                                <option value="4">Indefinido</option>
                                            </select>
                                        </td>
                                        @php
                                            $pendingClass = "";
                                            if ($info['pending'] == 0) {
                                                $pendingClass = "text-success";
                                            }
                                            if ($info['pending'] > 0) {
                                                $pendingClass = "text-danger";
                                            }
                                        @endphp
                                        <td class="text-end fw-bold {{$pendingClass}}">{{ $info['pending'] }}</td>
                                        @php
                                            $availableClass = "";
                                            if ($info['available'] > 0) {
                                                $availableClass = "text-success";
                                            }
                                            if ($info['available'] <= 0) {
                                                $availableClass = "text-danger";
                                            }
                                        @endphp
                                        <td class="text-end fw-bold {{$availableClass}}">{{ $info['available'] }}</td>
                                        @php
                                            $generalWarehouseClass = "";
                                            if ($info['general_warehouse'] > 0) {
                                                $generalWarehouseClass = "text-success";
                                            }
                                            if ($info['general_warehouse'] <= 0) {
                                                $generalWarehouseClass = "text-danger";
                                            }
                                        @endphp
                                        <td class="text-end fw-bold {{$generalWarehouseClass}}">{{ $info['general_warehouse'] }}</td>
                                        <td class="text-end">{{ $info['delivered'] }}</td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="text" inputmode="decimal" class="form-control text-end" wire:model="lines.{{ $i }}.quantity">
                                                <button type="button" class="btn btn-outline-secondary" title="Usar maximo" wire:click="useMax({{ $i }})">max</button>
                                            </div>
                                        </td>
                                        <td><button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeLine({{ $i }})">&times;</button></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center text-muted">Sin materiales. Use el buscador o "Mostrar todos".</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @error('lines') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    {{-- <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="allowEmpty" wire:model="allowEmpty">
        <label class="form-check-label" for="allowEmpty">Registrar movimiento en cero (sin materiales)</label>
    </div> --}}
    @if (count($movementErrors) || $errors->any())
        <p class="text-danger">Revise el detalle de errores en la parte superior del formulario</p>
    @endif
    <div id="state-tmpl" class="d-none">
        <div class="d-flex justify-content-start align-items-center user-name">
            <div class="d-flex flex-column">
                <span class="fw-medium text-primary">project_code</span>
                <div class="d-flex">
                    <span class="fw-medium text-info d-flex">status_name</span>&nbsp;-&nbsp;
                    <small class="data_class d-flex">extra_data</small>
                </div>
            </div>
        </div>
    </div>
    <style>
        .select2-results__option[role=option][aria-selected=true] {
            background-color: #7367f05e;
            color: #fff;
        }
    </style>
    @script
    <script>
        $(() => {
            const projectSelect = $('#projectId').select2({
                language: "es",
                placeholder: "Buscar por parte del codigo...",
                allowClear: true,
                delay: 600,
                width: 'resolve',
                ajax: {
                    url: '{{route("admin.projects.select2")}}',
                    dataType: 'json',
                    delay: 600,
                    data: function (params) {
                        return {
                            term: params.term || "",
                            page: params.page || 1,
                            limit: 10,
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.results,
                            pagination: data.pagination
                        };
                    },
                    cache: true,
                },
                templateResult: formatState
            }).on('select2:select', function (event) {
                $wire.selectProject(parseInt(event.params.data.id, 10));
            }).on('select2:clear', function () {
                $wire.selectProject(null);
            });

            $wire.on('project-selected', (event) => {
                projectSelect.find('option').filter(function () {
                    return this.value == event.projectId;
                }).remove();
                const option = new Option(event.projectCode, event.projectId, true, true);
                projectSelect.append(option).trigger('change.select2');
            });

            $wire.on('project-selection-cleared', () => {
                projectSelect.val(null).trigger('change.select2');
            });

            function formatState (state) {
                if (!state.id) {
                    return state.text;
                }
                var dataClass = "text-muted";
                var extraData = "";
                if (state.approved_reservation_number != "" && state.approved_reservation_number != null) {
                    dataClass = "text-success";
                    extraData = "Materiales cargados";
                }
                else
                {
                    dataClass = "text-warning";
                    extraData = "Sin materiales cargados";
                }
                var html = $('#state-tmpl').html();
                html = html.replace('project_code',state.text);
                html = html.replace('status_name',state.status_name);
                html = html.replace('extra_data',extraData);
                html = html.replace('data_class',dataClass);
                var $state = $(html);
                return $state;
            };

            const input = document.querySelector("#entryDate");
    
            flatpickr(input, {
                enableTime: true,
                dateFormat: "d-m-Y H:i",
                time_24hr: true,
                onChange: (selected, str) => $wire.set('entryDate', str),
            });
        });

        $wire.on('movement-saved', (event) => {
            window.open(event.url, '_blank');
        });
    </script>
    @endscript
</div>
