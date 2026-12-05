<?php

test('diretor nao acessa perfis de acesso', function () {
    $empresa = tenant();
    $diretor = usuarioTenant($empresa, 'diretor');

    $this->actingAs($diretor)
        ->get(route('regra.index'))
        ->assertForbidden();
});

test('superadmin acessa perfis de acesso', function () {
    $admin = superadmin();

    $this->actingAs($admin)
        ->get(route('regra.index'))
        ->assertOk();
});
