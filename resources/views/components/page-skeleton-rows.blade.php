@props(['count' => 4])
<div class="aps-rows">
    @for($i = 0; $i < $count; $i++)
        <div class="aps-row"><span class="aps-shape aps-row-icon"></span>
            <div class="aps-row-copy"><span class="aps-shape aps-line"></span><span class="aps-shape aps-short"></span>
            </div><span class="aps-shape aps-row-end"></span>
        </div>
    @endfor
</div>