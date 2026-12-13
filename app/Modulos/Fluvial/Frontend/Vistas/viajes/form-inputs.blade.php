<div id="formHeader" class="col-xs-12">
    <x-forms.input type="datetime" column="12 col-md-3 col-lg-2" name="TIFL_FECHA_INICIO" label="Fecha inicio" :value="now()" required />
    <x-forms.select column="12 col-md-7 col-lg-8" name="TIFL_EMBARCACION" required />
    <x-forms.input type="checkbox" column="12 col-md-2" name="TIFL_INDISPONIBILIDAD" label="Indisponibilidad" />
</div>

<div id="formTiempo" class="col-xs-12">
    <x-forms.select column="12 col-md-6" name="TIFL_RUTA" req />

    <x-forms.input type="number" column="12 col-md-2" name="TIFL_PERSONAS" label="Personas" size="999" req />
    <x-forms.input type="number" column="12 col-md-2" name="TIFL_SEMOVIENTES" label="Semovientes" size="999" req />
    <x-forms.input type="number" column="12 col-md-2" name="TIFL_MOTOS" label="Motos" size="999" req />

    <x-forms.input type="number" column="12 col-md-3 col-lg-2"
        name="TIFL_REMESAS" label="Remesas (Blt)"
        :addon="['text'=>'x'.$bultoPesoKg.'Kg', 'pos'=>'right']"
        size="99999" req
    />
    <x-forms.input type="number" column="12 col-md-3 col-lg-2"
        name="TIFL_AGRICOLAS" label="Agrícolas (Blt)"
        :addon="['text'=>'x'.$bultoPesoKg.'Kg', 'pos'=>'right']"
        size="99999" req
    />
    <x-forms.input type="number" column="12 col-md-3 col-lg-2"
        name="TIFL_CONSTRUCCION" label="Construcción (Blt)"
        :addon="['text'=>'x'.$bultoPesoConstKg.'Kg', 'pos'=>'right']"
        size="99999" req
    />

    <x-forms.input type="number" column="10 col-md-2 col-lg-2" name="TIFL_METRICA_ACTUAL" label="Horómetro" size="9999999" req />

    <div class="col-xs-2 col-md-1 col-lg-4" style="display: flex;justify-content: flex-end;">
        <button class="btn btn-primary" id="saveTiempo">
            <i class="far fa-plus fa-fw" aria-hidden="true"></i>
        </button>
    </div>
</div>

<div id="formIndisp" class="col-xs-12" style="display: none;">
    <x-forms.select column="12 col-md-6" name="TIFL_CAUSAL_INDISPONIBILIDAD" />

    <x-forms.select column="12 col-md-6" name="TIFL_CAUSAL_MANTENIMIENTO" disabled />

    <x-forms.input type="datetime" column="12 col-md-3"
        name="TIFL_FECHA_FIN" label="Fecha fin"
        :linkDate="['min' => 'TIFL_FECHA_INICIO', 'addDays' => 5/1440]"
        req
    />

    <x-forms.input type="file" column="12 col-md-8" name="TIFL_MTTO_DOCUMENTO" label="Documento Mantenimiento"
        accept=".pdf" disabled
    />

    <div class="col-xs-1" style="display: flex;justify-content: flex-end;">
        <button class="btn btn-primary" id="saveIndisp">
            <i class="far fa-plus fa-fw" aria-hidden="true"></i>
        </button>
    </div>

    <x-forms.input type="textarea" column="12" name="TIFL_OBSERVACIONES" label="Observaciones" maxlength="300" />
</div>