package main

import (
	"encoding/json"
	"fmt"
	"net/http"
	"strconv"
)

type Produk struct {
	ID    int    `json:"id"`
	Nama  string `json:"nama"`
	Harga int    `json:"harga"`
	Stok  int    `json:"stok"`
}

var produk = []Produk{
	{ID: 1, Nama: "Indomie Goreng", Harga: 3500, Stok: 10},
	{ID: 2, Nama: "VIT 1000ml", Harga: 3000, Stok: 40},
}

func main() {
	mux := http.NewServeMux()

	// GET All Produk
	mux.HandleFunc("GET /api/produk", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(produk)
	})

	// GET Single Produk
	mux.HandleFunc("GET /api/produk/{id}", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		idStr := r.PathValue("id")
		id, err := strconv.Atoi(idStr)
		if err != nil {
			http.Error(w, "Invalid ID", http.StatusBadRequest)
			return
		}

		for _, p := range produk {
			if p.ID == id {
				json.NewEncoder(w).Encode(p)
				return
			}
		}
		http.Error(w, "Produk not found", http.StatusNotFound)
	})

	// POST Create Produk
	mux.HandleFunc("POST /api/produk", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		var p Produk
		if err := json.NewDecoder(r.Body).Decode(&p); err != nil {
			http.Error(w, err.Error(), http.StatusBadRequest)
			return
		}
		produk = append(produk, p)
		json.NewEncoder(w).Encode(p)
	})

	// PUT Update Produk
	mux.HandleFunc("PUT /api/produk/{id}", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		idStr := r.PathValue("id")
		id, err := strconv.Atoi(idStr)
		if err != nil {
			http.Error(w, "Invalid ID", http.StatusBadRequest)
			return
		}

		var updatedProduk Produk
		if err := json.NewDecoder(r.Body).Decode(&updatedProduk); err != nil {
			http.Error(w, err.Error(), http.StatusBadRequest)
			return
		}

		for i, p := range produk {
			if p.ID == id {
				produk[i].Nama = updatedProduk.Nama
				produk[i].Harga = updatedProduk.Harga
				produk[i].Stok = updatedProduk.Stok
				produk[i].ID = id // Ensure ID stays same
				json.NewEncoder(w).Encode(produk[i])
				return
			}
		}
		http.Error(w, "Produk not found", http.StatusNotFound)
	})

	// DELETE Produk
	mux.HandleFunc("DELETE /api/produk/{id}", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		idStr := r.PathValue("id")
		id, err := strconv.Atoi(idStr)
		if err != nil {
			http.Error(w, "Invalid ID", http.StatusBadRequest)
			return
		}

		for i, p := range produk {
			if p.ID == id {
				produk = append(produk[:i], produk[i+1:]...)
				w.Write([]byte(`{"status":"deleted"}`))
				return
			}
		}
		http.Error(w, "Produk not found", http.StatusNotFound)
	})

	fmt.Println("Server running di localhost:8080")
	if err := http.ListenAndServe(":8080", mux); err != nil {
		fmt.Println("Error starting server:", err)
	}
}
