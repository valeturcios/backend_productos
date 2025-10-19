<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Producto;
use Illuminate\Support\Facades\Hash;

class ProductosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper: Crear usuario autenticado y obtener token
     */
    private function authenticatedUser()
    {
        $user = User::factory()->create([
            'password' => Hash::make('12345678')
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    /**
     * Test: Listar productos cuando hay productos
     */
    public function test_listar_productos()
    {
        $auth = $this->authenticatedUser();

        // Crear algunos productos de prueba
        Producto::factory()->count(3)->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->getJson('/api/productos');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'nombre', 'descripcion', 'precio', 'stock', 'created_at', 'updated_at']
                ]
            ])
            ->assertJson([
                'message' => 'Listado de productos.'
            ]);
    }

    /**
     * Test: Listar productos cuando no hay productos
     */
    public function test_listar_productos_vacio()
    {
        $auth = $this->authenticatedUser();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->getJson('/api/productos');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'No hay productos registrados.',
                'data' => []
            ]);
    }

    /**
     * Test: Crear producto (requiere autenticación)
     */
    public function test_crear_producto()
    {
        $auth = $this->authenticatedUser();

        $productoData = [
            'nombre' => 'Producto Test',
            'descripcion' => 'Descripción del producto test',
            'precio' => 99.99,
            'stock' => 50
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->postJson('/api/productos', $productoData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'producto' => ['id', 'nombre', 'descripcion', 'precio', 'created_at', 'updated_at']
            ])
            ->assertJson([
                'message' => 'Producto guardado correctamente',
                'producto' => [
                    'nombre' => $productoData['nombre'],
                    'descripcion' => $productoData['descripcion']
                ]
            ]);

        $this->assertDatabaseHas('productos', [
            'nombre' => $productoData['nombre']
        ]);
    }

    /**
     * Test: Mostrar un producto específico
     */
    public function test_mostrar_producto()
    {
        $auth = $this->authenticatedUser();
        $producto = Producto::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->getJson('/api/productos/' . $producto->id);

        $response->assertStatus(200)
            ->assertJson([
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'descripcion' => $producto->descripcion,
                'precio' => $producto->precio,
                'stock' => $producto->stock
            ]);
    }

    /**
     * Test: Actualizar producto (requiere autenticación)
     */
    public function test_actualizar_producto()
    {
        $auth = $this->authenticatedUser();
        $producto = Producto::factory()->create();

        $updateData = [
            'nombre' => 'Producto Actualizado',
            'descripcion' => 'Nueva descripción',
            'precio' => 149.99,
            'stock' => 75
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->putJson('/api/productos/' . $producto->id, $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'producto'
            ])
            ->assertJson([
                'message' => 'Producto actualizado correctamente',
                'producto' => [
                    'id' => $producto->id,
                    'nombre' => $updateData['nombre']
                ]
            ]);

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'nombre' => $updateData['nombre']
        ]);
    }

    /**
     * Test: Eliminar producto (requiere autenticación)
     */
    public function test_eliminar_producto()
    {
        $auth = $this->authenticatedUser();
        $producto = Producto::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->deleteJson('/api/productos/' . $producto->id);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Producto eliminado'
            ]);

        $this->assertDatabaseMissing('productos', [
            'id' => $producto->id
        ]);
    }

    /**
     * Test: Crear producto sin autenticación (debe fallar)
     */
    public function test_crear_producto_sin_autenticacion()
    {
        $productoData = [
            'nombre' => 'Producto Test',
            'descripcion' => 'Descripción',
            'precio' => 99.99,
            'stock' => 50
        ];

        $response = $this->postJson('/api/productos', $productoData);

        $response->assertStatus(401);
    }

    /**
     * Test: Crear producto con datos inválidos
     */
    public function test_crear_producto_datos_invalidos()
    {
        $auth = $this->authenticatedUser();

        $productoData = [
            'nombre' => '', // nombre vacío
            'precio' => -10 // precio negativo
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->postJson('/api/productos', $productoData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'precio']);
    }

    /**
     * Test: Crear producto sin precio (campo requerido)
     */
    public function test_crear_producto_sin_precio()
    {
        $auth = $this->authenticatedUser();

        $productoData = [
            'nombre' => 'Producto sin precio',
            'descripcion' => 'Este producto no tiene precio'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->postJson('/api/productos', $productoData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['precio']);
    }

    /**
     * Test: Mostrar producto que no existe
     */
    public function test_mostrar_producto_no_existe()
    {
        $auth = $this->authenticatedUser();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->getJson('/api/productos/99999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Producto no encontrado'
            ]);
    }

    /**
     * Test: Actualizar producto que no existe
     */
    public function test_actualizar_producto_no_existe()
    {
        $auth = $this->authenticatedUser();

        $updateData = [
            'nombre' => 'Producto Actualizado',
            'precio' => 149.99,
            'stock' => 75
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->putJson('/api/productos/99999', $updateData);

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Producto no encontrado'
            ]);
    }

    /**
     * Test: Eliminar producto que no existe
     */
    public function test_eliminar_producto_no_existe()
    {
        $auth = $this->authenticatedUser();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $auth['token'],
        ])->deleteJson('/api/productos/99999');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Producto no encontrado'
            ]);
    }

    /**
     * Test: Listar productos sin autenticación
     */
    public function test_listar_productos_sin_autenticacion()
    {
        $response = $this->getJson('/api/productos');

        $response->assertStatus(401);
    }
}
