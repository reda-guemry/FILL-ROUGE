<?php

test('the application reports healthy when it can query the database', function () {
    $this->get('/up')->assertOk();
});
