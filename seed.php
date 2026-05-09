<?php
require_once 'config.php';

$json = '[
  {
    "id": 1,
    "category": "Cakes",
    "title": "Chocolate Fudge Cake",
    "description": "Rich homemade chocolate sponge layered with fudge.",
    "price": 3200,
    "image": "https://images.pexels.com/photos/291528/pexels-photo-291528.jpeg?auto=compress&cs=tinysrgb&w=1200"
  },
  {
    "id": 2,
    "category": "Cakes",
    "title": "Red Velvet Cake",
    "description": "Soft red velvet cake with creamy frosting.",
    "price": 3000,
    "image": "Web Image/Red Velvet Cake.jfif"
  },
  {
    "id": 3,
    "category": "Cakes",
    "title": "Coffee Walnut Cake",
    "description": "Homemade coffee sponge cake with walnut crunch.",
    "price": 3100,
    "image": "Web Image/Coffee Walnut Cake.jfif"
  },
  {
    "id": 4,
    "category": "Cakes",
    "title": "Pineapple Cream Cake",
    "description": "Fresh cream pineapple cake with light sponge layers.",
    "price": 2900,
    "image": "Web Image/Pineapple Cream Cake.jfif"
  },
  {
    "id": 5,
    "category": "Cakes",
    "title": "Black Forest Cake",
    "description": "Classic black forest cake with cherry and cream.",
    "price": 3300,
    "image": "Web Image/Black Forest Cake.jfif"
  },
  {
    "id": 6,
    "category": "Cookies",
    "title": "Butter Almond Cookies",
    "description": "Crisp butter cookies with roasted almond flavor.",
    "price": 1100,
    "image": "Web Image/Butter Almond Cookies.jfif"
  },
  {
    "id": 7,
    "category": "Cookies",
    "title": "Nankhatai",
    "description": "Traditional homemade nankhatai with cardamom aroma.",
    "price": 780,
    "image": "Web Image/Nankhatai.jfif"
  },
  {
    "id": 8,
    "category": "Cookies",
    "title": "Coconut Macaroons",
    "description": "Soft coconut macaroons with golden baked edges.",
    "price": 820,
    "image": "Web Image/Coconut Macaroons.jfif"
  },
  {
    "id": 9,
    "category": "Cookies",
    "title": "Chocolate Chip Cookies",
    "description": "Chunky homemade cookies with dark chocolate chips.",
    "price": 1200,
    "image": "Web Image/Chocolate Chip Cookies.jfif"
  },
  {
    "id": 10,
    "category": "Cookies",
    "title": "Zeera Biscuit",
    "description": "Savory cumin biscuits baked in homemade style.",
    "price": 650,
    "image": "Web Image/Zeera Biscuit.jfif"
  },
  {
    "id": 11,
    "category": "Pastries",
    "title": "Vanilla Berry Pastry",
    "description": "Light vanilla cream pastry topped with fresh berries.",
    "price": 650,
    "image": "Web Image/Vanilla Berry Pastry.jfif"
  },
  {
    "id": 12,
    "category": "Pastries",
    "title": "Chocolate Mousse Pastry",
    "description": "Smooth chocolate mousse pastry with soft sponge base.",
    "price": 700,
    "image": "Web Image/Chocolate Mousse Pastry.jfif"
  },
  {
    "id": 13,
    "category": "Pastries",
    "title": "Pineapple Pastry",
    "description": "Fresh cream pineapple pastry in bakery style.",
    "price": 620,
    "image": "Web Image/Pineapple Pastry.jfif"
  },
  {
    "id": 14,
    "category": "Pastries",
    "title": "Coffee Caramel Pastry",
    "description": "Coffee-flavored pastry with silky caramel topping.",
    "price": 720,
    "image": "Web Image/Coffee Caramel Pastry.jfif"
  },
  {
    "id": 15,
    "category": "Pastries",
    "title": "Oreo Cream Pastry",
    "description": "Creamy pastry layered with crushed Oreo biscuits.",
    "price": 740,
    "image": "Web Image/Oreo Cream Pastry.jfif"
  },
  {
    "id": 16,
    "category": "Desserts",
    "title": "Gajar Halwa",
    "description": "Slow-cooked homemade carrot halwa with khoya and nuts.",
    "price": 950,
    "image": "Web Image/Gajar Halwa.jfif"
  },
  {
    "id": 17,
    "category": "Desserts",
    "title": "Shahi Kheer",
    "description": "Creamy rice kheer infused with saffron and cardamom.",
    "price": 700,
    "image": "Web Image/Shahi Kheer.jfif"
  },
  {
    "id": 18,
    "category": "Desserts",
    "title": "Lab-e-Shireen",
    "description": "Festive creamy dessert with fruit and jelly bits.",
    "price": 900,
    "image": "Web Image/Lab-e-Shireen.jfif"
  },
  {
    "id": 19,
    "category": "Desserts",
    "title": "Rabri Falooda",
    "description": "Rabri falooda topped with nuts and rose syrup.",
    "price": 880,
    "image": "Web Image/Rabri Falooda.jfif"
  },
  {
    "id": 20,
    "category": "Desserts",
    "title": "Zarda Rice Delight",
    "description": "Sweet saffron rice dessert with dry fruits.",
    "price": 860,
    "image": "Web Image/Zarda Rice Delight.jfif"
  },
  {
    "id": 21,
    "category": "Snacks",
    "title": "Chicken Patties",
    "description": "Flaky puff patties with spicy homemade chicken filling.",
    "price": 240,
    "image": "Web Image/Chicken Patties.jfif"
  },
  {
    "id": 22,
    "category": "Snacks",
    "title": "Aloo Patties",
    "description": "Homemade puff patties stuffed with masala potatoes.",
    "price": 200,
    "image": "Web Image/Aloo Patties.jfif"
  },
  {
    "id": 23,
    "category": "Snacks",
    "title": "Mini Pizza Buns",
    "description": "Soft buns topped with homemade pizza filling.",
    "price": 280,
    "image": "Web Image/Mini Pizza Buns.jfif"
  },
  {
    "id": 24,
    "category": "Snacks",
    "title": "Chicken Bread",
    "description": "Baked bread roll stuffed with creamy chicken filling.",
    "price": 520,
    "image": "Web Image/Chicken Bread.jfif"
  },
  {
    "id": 25,
    "category": "Snacks",
    "title": "Cheese Samosa",
    "description": "Crispy baked samosa filled with cheese and herbs.",
    "price": 260,
    "image": "Web Image/Cheese Samosa.jfif"
  }
]';

$items = json_decode($json, true);

// Check if products are already seeded
$check = $conn->query("SELECT count(*) as total FROM products");
$row = $check->fetch_assoc();
if ($row['total'] == 0) {
    $stmt = $conn->prepare("INSERT INTO products (id, title, category, description, price, image) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($items as $item) {
        $stmt->bind_param("isssds", $item['id'], $item['title'], $item['category'], $item['description'], $item['price'], $item['image']);
        $stmt->execute();
    }
    echo "Seed completed!";
} else {
    echo "Database already seeded.";
}
?>
